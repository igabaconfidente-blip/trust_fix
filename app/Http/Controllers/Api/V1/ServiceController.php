<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\AvailabilityBlock;
use App\Models\Quotation;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\TechnicianAvailability;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ServiceController extends Controller
{
    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'technician_id' => 'required|integer|exists:users,id',
            'sector_id' => 'required|integer|exists:service_sectors,id',
            'problem_description' => 'required|string',
            'service_address' => 'required|string|max:255',
            'requested_start' => 'required|date',
            'requested_end' => 'required|date|after:requested_start',
        ]);
        $technician = User::findOrFail($data['technician_id']);
        $profile = TechnicianProfile::where('user_id', $technician->id)->first();
        if ($technician->role !== 'TECHNICIAN' || !$profile || $profile->application_status !== 'APPROVED' || $technician->account_status !== 'ACTIVE') {
            return response()->json(['message' => 'Technician is not available.', 'code' => 'TECHNICIAN_UNAVAILABLE'], 409);
        }
        if (!\App\Models\TechnicianService::where('technician_id', $profile->id)->where('sector_id', $data['sector_id'])->where('is_active', true)->exists()) {
            return response()->json(['message' => 'Technician does not offer this sector.', 'code' => 'SECTOR_NOT_OFFERED'], 422);
        }
        $start = Carbon::parse($data['requested_start']);
        $end = Carbon::parse($data['requested_end']);
        $availability = TechnicianAvailability::where('technician_id', $profile->id)
            ->where('day_of_week', $start->dayOfWeek)
            ->where('is_available', true)
            ->where('start_time', '<=', $start->format('H:i:s'))
            ->where('end_time', '>=', $end->format('H:i:s'))
            ->exists();
        if (!$availability) {
            return response()->json(['message' => 'Technician is unavailable during the requested hours.', 'code' => 'TECHNICIAN_UNAVAILABLE'], 409);
        }
        $blocked = AvailabilityBlock::where('technician_id', $profile->id)
            ->where('start_at', '<', $end)->where('end_at', '>', $start)->exists();
        if ($blocked) {
            return response()->json(['message' => 'Technician is unavailable during the requested period.', 'code' => 'TECHNICIAN_UNAVAILABLE'], 409);
        }
        $conflict = Booking::where('technician_id', $technician->id)->where('status', '!=', 'CANCELLED')
            ->where('start_at', '<', $end)->where('end_at', '>', $start)->exists();
        if ($conflict) return response()->json(['message' => 'The requested time overlaps another booking.', 'code' => 'TECHNICIAN_UNAVAILABLE'], 409);

        $serviceRequest = ServiceRequest::create([
            'client_id' => $request->user()->id, 'technician_id' => $technician->id, 'sector_id' => $data['sector_id'],
            'problem_description' => $data['problem_description'], 'service_address' => $data['service_address'],
            'requested_start' => $start, 'requested_end' => $end, 'status' => 'REQUESTED',
        ]);
        Notification::create(['user_id' => $technician->id, 'title' => 'New service request', 'message' => 'You have received a new service request.']);
        return response()->json(['request' => $serviceRequest], 201);
    }

    public function requests(Request $request)
    {
        $query = ServiceRequest::query();
        if ($request->user()->role === 'CLIENT') $query->where('client_id', $request->user()->id);
        elseif ($request->user()->role === 'TECHNICIAN') $query->where('technician_id', $request->user()->id);
        return response()->json(['data' => $query->latest()->get()]);
    }

    public function acceptRequest(Request $request, ServiceRequest $serviceRequest)
    {
        if ($serviceRequest->technician_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        if ($serviceRequest->status !== 'REQUESTED') {
            return response()->json(['message' => 'Invalid request state.', 'code' => 'INVALID_STATE'], 409);
        }
        $serviceRequest->update(['status' => 'ACCEPTED']);
        Notification::create(['user_id' => $serviceRequest->client_id, 'title' => 'Request accepted', 'message' => 'The technician accepted your service request.']);
        return response()->json(['request' => $serviceRequest]);
    }

    public function declineRequest(Request $request, ServiceRequest $serviceRequest)
    {
        if ($serviceRequest->technician_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        if (!in_array($serviceRequest->status, ['REQUESTED', 'ACCEPTED'], true)) {
            return response()->json(['message' => 'Invalid request state.', 'code' => 'INVALID_STATE'], 409);
        }
        $serviceRequest->update(['status' => 'DECLINED']);
        Notification::create(['user_id' => $serviceRequest->client_id, 'title' => 'Request declined', 'message' => 'The technician declined your service request.']);
        return response()->json(['request' => $serviceRequest]);
    }

    public function quotation(Request $request, ServiceRequest $serviceRequest)
    {
        if ($request->user()->role !== 'TECHNICIAN' || $serviceRequest->technician_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        if ($serviceRequest->status !== 'ACCEPTED') {
            return response()->json(['message' => 'Request must be accepted before quoting.', 'code' => 'INVALID_STATE'], 409);
        }
        $data = $request->validate(['amount' => 'required|numeric|min:0.01', 'currency' => 'required|string|size:3', 'explanation' => 'nullable|string']);
        $quotation = Quotation::create([
            'request_id' => $serviceRequest->id, 'technician_id' => $request->user()->id,
            'amount' => $data['amount'], 'currency' => strtoupper($data['currency']), 'explanation' => $data['explanation'] ?? null,
            'status' => 'PENDING', 'submitted_at' => now(),
        ]);
        $serviceRequest->update(['status' => 'QUOTED']);
        return response()->json(['quotation' => $quotation], 201);
    }

    public function acceptQuotation(Request $request, Quotation $quotation)
    {
        $serviceRequest = $quotation->request_id ? ServiceRequest::findOrFail($quotation->request_id) : null;
        if (!$serviceRequest || $serviceRequest->client_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        if ($quotation->status !== 'PENDING') return response()->json(['message' => 'Quotation is not pending.', 'code' => 'INVALID_STATE'], 409);

        return DB::transaction(function () use ($quotation, $serviceRequest) {
            $conflict = Booking::where('technician_id', $serviceRequest->technician_id)->where('status', '!=', 'CANCELLED')
                ->where('start_at', '<', $serviceRequest->requested_end)->where('end_at', '>', $serviceRequest->requested_start)->lockForUpdate()->exists();
            if ($conflict) return response()->json(['message' => 'Time slot is no longer available.', 'code' => 'TECHNICIAN_UNAVAILABLE'], 409);

            $quotation->update(['status' => 'ACCEPTED', 'client_decided_at' => now()]);
            $serviceRequest->update(['status' => 'QUOTED']);
            $booking = Booking::create([
                'request_id' => $serviceRequest->id, 'client_id' => $serviceRequest->client_id, 'technician_id' => $serviceRequest->technician_id,
                'start_at' => $serviceRequest->requested_start, 'end_at' => $serviceRequest->requested_end,
                'agreed_amount' => $quotation->amount, 'currency' => $quotation->currency, 'status' => 'CONFIRMED', 'confirmed_at' => now(),
            ]);
            Notification::create(['user_id' => $serviceRequest->technician_id, 'title' => 'Booking confirmed', 'message' => 'Your quotation was accepted and a booking was confirmed.']);
            return response()->json(['booking' => $booking], 201);
        });
    }

    public function declineQuotation(Request $request, Quotation $quotation)
    {
        $serviceRequest = ServiceRequest::findOrFail($quotation->request_id);
        if ($serviceRequest->client_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        if ($quotation->status !== 'PENDING') return response()->json(['message' => 'Quotation is not pending.', 'code' => 'INVALID_STATE'], 409);
        $quotation->update(['status' => 'DECLINED', 'client_decided_at' => now()]);
        $serviceRequest->update(['status' => 'DECLINED']);
        return response()->json(['message' => 'Quotation declined.', 'quotation' => $quotation]);
    }

    public function bookings(Request $request)
    {
        $query = Booking::query();
        if ($request->user()->role === 'CLIENT') $query->where('client_id', $request->user()->id);
        elseif ($request->user()->role === 'TECHNICIAN') $query->where('technician_id', $request->user()->id);
        return response()->json(['data' => $query->latest()->get()]);
    }

    public function updateBookingStatus(Request $request, Booking $booking)
    {
        if ($booking->technician_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        }
        $data = $request->validate(['status' => 'required|in:IN_PROGRESS,COMPLETED']);
        $allowed = ($booking->status === 'CONFIRMED' && $data['status'] === 'IN_PROGRESS')
            || ($booking->status === 'IN_PROGRESS' && $data['status'] === 'COMPLETED');
        if (!$allowed) return response()->json(['message' => 'Invalid booking status transition.', 'code' => 'INVALID_STATE'], 409);
        $updates = ['status' => $data['status']];
        if ($data['status'] === 'COMPLETED') $updates['completed_at'] = now();
        $booking->update($updates);
        Notification::create(['user_id' => $booking->client_id, 'title' => 'Booking updated', 'message' => 'Your booking status changed to '.$data['status'].'.']);
        return response()->json(['booking' => $booking]);
    }

    public function cancelBooking(Request $request, Booking $booking)
    {
        $user = $request->user();
        $authorized = $user->role === 'ADMIN' || $booking->client_id === $user->id || $booking->technician_id === $user->id;
        if (!$authorized) return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        if (in_array($booking->status, ['COMPLETED', 'CANCELLED'], true)) {
            return response()->json(['message' => 'Booking cannot be cancelled.', 'code' => 'INVALID_STATE'], 409);
        }
        $data = $request->validate(['reason' => 'required|string|max:1000']);
        $booking->update([
            'status' => 'CANCELLED', 'cancelled_at' => now(), 'cancelled_by' => $user->id,
            'cancellation_reason' => $data['reason'],
        ]);
        return response()->json(['booking' => $booking]);
    }

    public function notifications(Request $request)
    {
        return response()->json(['data' => Notification::where('user_id', $request->user()->id)->latest()->get()]);
    }

    public function readNotification(Request $request, Notification $notification)
    {
        if ($notification->user_id !== $request->user()->id) return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        $notification->update(['read_at' => now()]);
        return response()->json(['notification' => $notification]);
    }

    public function review(Request $request, Booking $booking)
    {
        if ($booking->client_id !== $request->user()->id) return response()->json(['message' => 'Forbidden.', 'code' => 'FORBIDDEN'], 403);
        if ($booking->status !== 'COMPLETED') return response()->json(['message' => 'Booking is not completed.', 'code' => 'INVALID_STATE'], 422);
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'message' => 'nullable|string|max:2000']);
        if ($booking->review()->exists()) return response()->json(['message' => 'Booking already reviewed.', 'code' => 'DUPLICATE_REVIEW'], 409);
        $review = \App\Models\Review::create(['booking_id' => $booking->id, 'client_id' => $request->user()->id, 'technician_id' => $booking->technician_id, 'rating' => $data['rating'], 'message' => $data['message'] ?? null]);
        return response()->json(['review' => $review], 201);
    }
}
