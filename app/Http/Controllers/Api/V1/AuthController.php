<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function registerClient(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30|unique:users,phone',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']), 'role' => 'CLIENT', 'account_status' => 'ACTIVE',
        ]);
        return response()->json(['message' => 'Client registered.', 'user' => $user], 201);
    }

    public function registerTechnician(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:30|unique:users,phone',
            'password' => ['required', 'confirmed', Password::min(8)],
            'biography' => 'nullable|string',
            'experience_years' => 'nullable|integer|min:0',
            'service_area' => 'nullable|string|max:255',
            'sector_ids' => 'nullable|array',
            'sector_ids.*' => 'integer|exists:service_sectors,id',
        ]);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']), 'role' => 'TECHNICIAN', 'account_status' => 'ACTIVE',
        ]);
        $profile = TechnicianProfile::create([
            'user_id' => $user->id, 'biography' => $data['biography'] ?? null,
            'experience_years' => $data['experience_years'] ?? 0, 'service_area' => $data['service_area'] ?? null,
            'application_status' => 'PENDING', 'submitted_at' => now(),
        ]);
        foreach ($data['sector_ids'] ?? [] as $sectorId) {
            \App\Models\TechnicianService::create(['technician_id' => $profile->id, 'sector_id' => $sectorId, 'is_active' => true]);
        }
        return response()->json(['message' => 'Technician application submitted and awaiting review.', 'application_status' => 'PENDING'], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $credentials['email'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password) || $user->account_status !== 'ACTIVE') {
            return response()->json(['message' => 'Invalid credentials or inactive account.', 'code' => 'UNAUTHORIZED'], 401);
        }
        $token = $user->createToken('api')->plainTextToken;
        return response()->json(['token' => $token, 'user' => $user]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->load('technicianProfile')]);
    }

    public function updateMe(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:30|unique:users,phone,'.$user->id,
        ]);
        $user->update($data);

        if ($user->role === 'TECHNICIAN' && $request->hasAny(['biography', 'experience_years', 'business_name', 'service_area'])) {
            $profileData = $request->validate([
                'biography' => 'sometimes|nullable|string',
                'experience_years' => 'sometimes|integer|min:0',
                'business_name' => 'sometimes|nullable|string|max:255',
                'service_area' => 'sometimes|nullable|string|max:255',
            ]);
            $user->technicianProfile()->updateOrCreate(['user_id' => $user->id], $profileData);
        }

        return response()->json(['user' => $user->fresh()->load('technicianProfile')]);
    }
}
