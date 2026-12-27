<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    public function push(Request $request)
    {
        $user = auth('api')->user();
        $payload = $request->all();

        DB::transaction(function () use ($payload, $user) {
            // Households (Last-Write-Wins + Territorial check)
            foreach ($payload['households'] ?? [] as $row) {
                $existing = DB::table('households')->where('id', $row['id'])->first();
                if ($existing && $existing->assigned_hew_id !== $user->id) {
                    continue; // ሌላ HEW ቤተሰብ እንዳትቀይር
                }
                DB::table('households')->updateOrInsert(
                    ['id' => $row['id']],
                    array_merge($row, ['assigned_hew_id' => $user->id, 'updated_at' => now()])
                );
            }

            // Append-Only Tables (visits, immunizations, health_education_sessions)
            foreach (['visits', 'immunizations', 'health_education_sessions', 'referrals'] as $table) {
                foreach ($payload[$table] ?? [] as $row) {
                    DB::table($table)->insertOrIgnore($row);
                }
            }
        });

        return response()->json(['message' => 'Sync push completed', 'server_time' => now()->toIso8601String()]);
    }

    public function pull(Request $request)
    {
        $user = auth('api')->user();
        $since = $request->query('last_synced_at', '1970-01-01T00:00:00Z');

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'campaigns' => DB::table('campaigns')->where('is_active', true)->where('updated_at', '>=', $since)->get(),
            'households' => DB::table('households')->where('assigned_hew_id', $user->id)->where('updated_at', '>=', $since)->get(),
            'referrals' => DB::table('referrals')->where('referred_by', $user->id)->where('updated_at', '>=', $since)->get(),
            'facilities' => DB::table('facilities')->where('updated_at', '>=', $since)->get(),
        ]);
    }
}