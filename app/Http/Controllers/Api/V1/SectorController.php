<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ServiceSector;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Http\Request;

class SectorController extends Controller
{
    public function index() { return response()->json(['data' => ServiceSector::where('is_active', true)->get()]); }

    public function show(ServiceSector $sector)
    {
        if (!$sector->is_active) {
            return response()->json(['message' => 'Sector not found.', 'code' => 'NOT_FOUND'], 404);
        }

        return response()->json(['sector' => $sector]);
    }

    public function technicians(ServiceSector $sector)
    {
        $technicians = TechnicianProfile::where('application_status', 'APPROVED')
            ->whereHas('services', fn($q) => $q->where('sector_id', $sector->id)->where('is_active', true))
            ->whereHas('user', fn($q) => $q->where('account_status', 'ACTIVE'))
            ->with('user:id,name,email,phone,account_status')->get();
        return response()->json(['data' => $technicians]);
    }

    public function publicProfile(User $user)
    {
        $profile = TechnicianProfile::where('user_id', $user->id)
            ->where('application_status', 'APPROVED')
            ->whereHas('user', fn($q) => $q->where('account_status', 'ACTIVE'))
            ->with(['user:id,name,phone,account_status', 'services.sector'])
            ->first();

        if (!$profile) return response()->json(['message' => 'Technician not found.', 'code' => 'NOT_FOUND'], 404);

        $reviews = Review::where('technician_id', $user->id)->get();
        $profile->setAttribute('average_rating', $reviews->avg('rating'));
        $profile->setAttribute('review_count', $reviews->count());

        return response()->json(['technician' => $profile]);
    }

    public function reviews(User $user)
    {
        return response()->json([
            'data' => Review::where('technician_id', $user->id)->latest()->get(),
        ]);
    }
}
