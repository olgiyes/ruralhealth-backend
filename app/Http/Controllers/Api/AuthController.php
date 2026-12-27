<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\User;
use OpenApi\Attributes as OA;

#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT"
)]
class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/auth/register",
        tags: ["Auth"],
        summary: "Register with Auto-Verification against authorized_staff",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["phone", "full_name", "password", "device_id"],
                properties: [
                    new OA\Property(property: "phone", type: "string", example: "0912345678"),
                    new OA\Property(property: "email", type: "string", example: "aster@health.gov.et"),
                    new OA\Property(property: "full_name", type: "string", example: "Aster Worku"),
                    new OA\Property(property: "password", type: "string", example: "Secret123!"),
                    new OA\Property(property: "device_id", type: "string", example: "android-uuid-123"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Registered (ACTIVE if matched, PENDING_APPROVAL otherwise)"),
            new OA\Response(response: 422, description: "Validation error")
        ]
    )]
    public function register(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'full_name' => 'required|string',
            'password' => 'required|string|min:6',
            'device_id' => 'required|string',
        ]);

        // 1. በ authorized_staff ዝርዝር ውስጥ መኖሩን ፈትሽ
       $result = DB::transaction(function () use ($data) {
    $roster = DB::table('authorized_staff')
        ->where('phone', $data['phone'])
        ->where('is_claimed', false)
        ->lockForUpdate()
        ->first();

    $status = $roster ? 'ACTIVE' : 'PENDING_APPROVAL';
    $role = $roster ? $roster->role : 'HEW';

    $user = User::create([
        'id' => (string) Str::uuid(),
        'employee_id' => $roster->employee_id ?? null,
        'full_name' => $roster->full_name ?? $data['full_name'],
        'phone' => $data['phone'],
        'email' => $data['email'] ?? ($roster->email ?? null),
        'password' => Hash::make($data['password']),
        'role' => $role,
        'account_status' => $status,
        'facility_id' => $roster->facility_id ?? null,
        'assigned_got' => $roster->assigned_got ?? null,
        'device_id' => $data['device_id'],
    ]);

    if ($roster) {
        DB::table('authorized_staff')
            ->where('id', $roster->id)
            ->where('is_claimed', false)
            ->update(['is_claimed' => true, 'updated_at' => now()]);
    }

    return [$user, $status];
});

[$user, $status] = $result;
$token = $status === 'ACTIVE' ? JWTAuth::fromUser($user) : null;

        return response()->json([
            'message' => $status === 'ACTIVE'
                ? 'Verified automatically and activated.'
                : 'Account pending health center admin approval.',
            'status' => $status,
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    #[OA\Post(
        path: "/api/auth/login",
        tags: ["Auth"],
        summary: "Login with JWT and Device Binding check",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["phone", "password", "device_id"],
                properties: [
                    new OA\Property(property: "phone", type: "string", example: "0912345678"),
                    new OA\Property(property: "password", type: "string", example: "Secret123!"),
                    new OA\Property(property: "device_id", type: "string", example: "android-uuid-123"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Authenticated"),
            new OA\Response(response: 401, description: "Invalid credentials"),
            new OA\Response(response: 403, description: "Pending approval or wrong device")
        ]
    )]
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
            'device_id' => 'required|string',
        ]);

        $user = User::where('phone', $credentials['phone'])->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if ($user->account_status !== 'ACTIVE') {
            return response()->json(['error' => 'Account pending health center approval'], 403);
        }

        // Device Binding Check (ለHEW ሞባይል አፕ ብቻ)
        if ($user->role === 'HEW' && $user->device_id && $user->device_id !== $credentials['device_id']) {
            return response()->json(['error' => 'Account is bound to another device. Contact Admin to reset.'], 403);
        }

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }
}