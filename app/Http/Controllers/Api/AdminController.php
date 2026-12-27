<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    // 1. Pre-register authorized staff (ለ Auto-Approval)
    public function addAuthorizedStaff(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|string|unique:authorized_staff,employee_id',
            'phone' => 'required|string|unique:authorized_staff,phone',
            'email' => 'nullable|email|unique:authorized_staff,email',
            'full_name' => 'required|string',
            'role' => 'required|in:ADMIN,HEW,HEALTH_CENTER_STAFF',
            'facility_id' => 'nullable|uuid',
            'assigned_got' => 'nullable|string',
        ]);

        $id = (string) Str::uuid();
        DB::table('authorized_staff')->insert(array_merge($data, [
            'id' => $id,
            'is_claimed' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['message' => 'Staff added to auto-approval roster', 'id' => $id], 201);
    }

    // 2. Approve / Reject pending user (በ roster ያልተገኘ ሰው)
    public function approveUser(Request $request, string $id)
    {
        $data = $request->validate([
            'role' => 'required|in:ADMIN,HEW,HEALTH_CENTER_STAFF',
            'facility_id' => 'nullable|uuid',
            'assigned_got' => 'nullable|string',
        ]);

        $user = User::findOrFail($id);
        $user->update(array_merge($data, ['account_status' => 'ACTIVE']));

        return response()->json(['message' => 'User approved', 'user' => $user]);
    }

    // 3. Remote Lock / Device Reset (ስልክ ሲጠፋ ወይም ሲቀየር)
    public function lockOrResetDevice(Request $request, string $id)
    {
        $data = $request->validate([
            'account_status' => 'nullable|in:ACTIVE,SUSPENDED',
            'reset_device' => 'nullable|boolean',
        ]);

        $user = User::findOrFail($id);
        if (isset($data['account_status'])) {
            $user->account_status = $data['account_status'];
        }
        if (!empty($data['reset_device'])) {
            $user->device_id = null;
        }
        $user->save();

        return response()->json(['message' => 'User security updated', 'user' => $user]);
    }

    // 4. Create / Toggle Campaign Mode
    public function storeCampaign(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'vaccine_type' => 'required|string',
            'target_min_months' => 'integer|min:0',
            'target_max_months' => 'integer|min:0',
            'target_gots' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'boolean',
        ]);

        $id = (string) Str::uuid();
        DB::table('campaigns')->insert(array_merge($data, [
            'id' => $id,
            'created_by' => auth('api')->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return response()->json(['message' => 'Campaign created', 'id' => $id], 201);
    }
}