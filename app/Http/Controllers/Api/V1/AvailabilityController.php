<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use App\Models\TechnicianAvailability;
use App\Models\TechnicianProfile;
use Illuminate\Http\Request;
use App\Models\User;

class AvailabilityController extends Controller
{
    public function forTechnician(User $user)
    {
        $profile = TechnicianProfile::where('user_id', $user->id)
            ->where('application_status', 'APPROVED')
            ->whereHas('user', fn($query) => $query->where('account_status', 'ACTIVE'))
            ->first();

        if (!$profile) {
            return response()->json([
                'message' => 'Approved technician not found.',
                'code' => 'NOT_FOUND',
            ], 404);
        }

        return response()->json([
            'technician' => [
                'id' => $user->id,
                'name' => $user->name,
            ],
            'availability' => TechnicianAvailability::where('technician_id', $profile->id)
                ->orderBy('day_of_week')
                ->get(),
            'blocks' => AvailabilityBlock::where('technician_id', $profile->id)
                ->where('end_at', '>=', now())
                ->orderBy('start_at')
                ->get(),
        ]);
    }

    public function index(Request $request)
    {
        $profile = TechnicianProfile::where('user_id', $request->user()->id)->firstOrFail();
        return response()->json([
            'availability' => TechnicianAvailability::where('technician_id', $profile->id)->get(),
            'blocks' => AvailabilityBlock::where('technician_id', $profile->id)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $profile = TechnicianProfile::where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate([
            'day_of_week' => 'required|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_available' => 'sometimes|boolean',
        ]);
        $availability = TechnicianAvailability::create([
            'technician_id' => $profile->id,
            'day_of_week' => $data['day_of_week'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'is_available' => $data['is_available'] ?? true,
        ]);
        return response()->json(['availability' => $availability], 201);
    }

    public function block(Request $request)
    {
        $profile = TechnicianProfile::where('user_id', $request->user()->id)->firstOrFail();
        $data = $request->validate([
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'reason' => 'nullable|string|max:255',
        ]);
        $block = AvailabilityBlock::create([
            'technician_id' => $profile->id,
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'reason' => $data['reason'] ?? null,
        ]);
        return response()->json(['block' => $block], 201);
    }
}
