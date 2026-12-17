<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ServiceSector;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function applications(Request $request)
    {
        $query = TechnicianProfile::with('user');
        if ($request->filled('status')) $query->where('application_status', $request->status);
        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function application(TechnicianProfile $application)
    {
        return response()->json([
            'application' => $application->load('user', 'services.sector'),
        ]);
    }

    public function approveApplication(Request $request, TechnicianProfile $application)
    {
        $data = $request->validate(['decision_note' => 'nullable|string']);
        return $this->decideApplication($request, $application, 'APPROVED', $data['decision_note'] ?? null);
    }

    public function rejectApplication(Request $request, TechnicianProfile $application)
    {
        $data = $request->validate(['decision_note' => 'required|string']);
        return $this->decideApplication($request, $application, 'REJECTED', $data['decision_note']);
    }

    private function decideApplication(Request $request, TechnicianProfile $application, string $decision, ?string $note)
    {
        $application->update([
            'application_status' => $decision, 'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(), 'decision_note' => $note,
        ]);
        AuditLog::create([
            'actor_user_id' => $request->user()->id, 'action' => 'technician_application_'.$decision,
            'target_type' => TechnicianProfile::class, 'target_id' => $application->id,
            'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);
        return response()->json(['message' => 'Application '.$decision.'.', 'application' => $application]);
    }

    public function users(Request $request)
    {
        $data = $request->validate([
            'search' => 'nullable|string|max:255',
            'role' => 'nullable|in:ADMIN,TECHNICIAN,CLIENT',
            'account_status' => 'nullable|in:ACTIVE,SUSPENDED,DEACTIVATED',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = User::query();
        if (!empty($data['search'])) {
            $search = $data['search'];
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }
        if (!empty($data['role'])) {
            $query->where('role', $data['role']);
        }
        if (!empty($data['account_status'])) {
            $query->where('account_status', $data['account_status']);
        }

        return response()->json(['data' => $query->latest()->paginate($data['per_page'] ?? 20)]);
    }

    public function updateUserStatus(Request $request, User $user)
    {
        $data = $request->validate(['account_status' => 'required|in:ACTIVE,SUSPENDED,DEACTIVATED']);
        $user->update(['account_status' => $data['account_status']]);
        AuditLog::create([
            'actor_user_id' => $request->user()->id, 'action' => 'user_status_changed',
            'target_type' => User::class, 'target_id' => $user->id,
            'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);
        return response()->json(['message' => 'Account status updated.', 'user' => $user]);
    }

    public function storeSector(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|unique:service_sectors,name', 'description' => 'nullable|string', 'is_active' => 'sometimes|boolean']);
        $sector = ServiceSector::create($data);
        return response()->json(['sector' => $sector], 201);
    }

    public function updateSector(Request $request, ServiceSector $sector)
    {
        $data = $request->validate(['name' => 'sometimes|string|unique:service_sectors,name,'.$sector->id, 'description' => 'nullable|string', 'is_active' => 'sometimes|boolean']);
        $sector->update($data);
        return response()->json(['sector' => $sector]);
    }

    public function deleteSector(ServiceSector $sector)
    {
        $sector->delete();
        return response()->json(null, 204);
    }
}
