<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SyncRecord;
use App\Models\CloudAccount;

class SyncRecordController extends Controller
{
    public function pull(Request $request, $cloud_id)
    {
        // Get all records that are updated strictly AFTER the provided timestamp.
        $lastSync = $request->query('last_sync', '2000-01-01 00:00:00');
        
        $records = SyncRecord::where('cloud_id', $cloud_id)
            ->where('client_updated_at', '>', $lastSync)
            ->get();
            
        $account = CloudAccount::firstOrCreate(
            ['cloud_id' => $cloud_id],
            ['role' => 'free']
        );
        $account->touch(); // Update last activity

        if ($account->role === 'banned' || ($account->banned_until && $account->banned_until > now())) {
            return response()->json([
                'error' => 'Account is temporarily banned.',
                'ban_reason' => $account->ban_reason,
                'banned_until' => $account->banned_until->toISOString()
            ], 403);
        }

        $limits = $this->getLimits($account);

        return response()->json([
            'server_time' => now()->toISOString(),
            'records' => $records,
            'account' => $limits
        ]);
    }

    private function getLimits($account)
    {
        $roleSlug = $account->role;
        
        if ($roleSlug === 'premium' && $account->premium_expires_at && $account->premium_expires_at < now()) {
            $roleSlug = 'free'; // effectively
        }

        $roleObj = \App\Models\Role::where('slug', $roleSlug)->first();
        $baseMaxTotal = $roleObj ? $roleObj->max_total_records : 5000;
        $baseMaxDaily = $roleObj ? $roleObj->max_daily_syncs : 5;

        // Calculate total active records in cloud
        $totalCloudRecords = SyncRecord::where('cloud_id', $account->cloud_id)
            ->where('is_deleted', false)
            ->count();

        return [
            'role' => $roleSlug,
            'max_total_records' => $account->max_total_records ?? $baseMaxTotal,
            'max_daily_syncs' => $account->max_daily_syncs ?? $baseMaxDaily,
            'max_payload_chunk' => 1000,
            'total_cloud_records' => $totalCloudRecords
        ];
    }

    public function push(Request $request, $cloud_id)
    {
        if (strlen($cloud_id) > 64) {
            abort(400, 'Invalid cloud_id');
        }

        $validated = $request->validate([
            'records' => 'required|array|max:1000',
            'records.*.id' => 'required|string|max:36',
            'records.*.encrypted_payload' => 'required|string|max:2048',
            'records.*.is_deleted' => 'boolean',
            'records.*.client_updated_at' => 'required|date',
            'overwrite_oldest' => 'boolean'
        ]);

        $records = $validated['records'];
        $overwriteOldest = $validated['overwrite_oldest'] ?? false;
        
        $account = CloudAccount::firstOrCreate(
            ['cloud_id' => $cloud_id],
            ['role' => 'free']
        );
        
        if ($account->role === 'banned') {
            return response()->json(['error' => 'Account is banned'], 403);
        }

        $limits = $this->getLimits($account);
        $maxTotalRecords = $limits['max_total_records'];

        // Sort incoming records by client_updated_at descending to prioritize newest updates (loop prevention / quota priority)
        usort($records, function($a, $b) {
            return strtotime($b['client_updated_at']) - strtotime($a['client_updated_at']);
        });

        $savedIds = [];
        $skippedIds = [];

        // Active records count
        $activeCount = SyncRecord::where('cloud_id', $cloud_id)->where('is_deleted', false)->count();

        foreach ($records as $rec) {
            $existing = SyncRecord::find($rec['id']);
            $willBeActive = !($rec['is_deleted'] ?? false);

            if ($willBeActive) {
                // If it is a new record or was previously deleted in the DB
                $isNewActive = !$existing || $existing->is_deleted;
                if ($isNewActive) {
                    if ($activeCount >= $maxTotalRecords) {
                        if ($overwriteOldest) {
                            // Find the oldest active record in database and mark as deleted
                            $oldestActive = SyncRecord::where('cloud_id', $cloud_id)
                                ->where('is_deleted', false)
                                ->orderBy('client_updated_at', 'asc')
                                ->first();
                            
                            if ($oldestActive) {
                                $oldestActive->update([
                                    'is_deleted' => true,
                                    'client_updated_at' => now()
                                ]);
                                $activeCount--;
                            }
                        } else {
                            // Skip this record because limits are reached and overwrite is false
                            $skippedIds[] = $rec['id'];
                            continue;
                        }
                    }
                }
            }

            $clientUpdatedAt = \Carbon\Carbon::parse($rec['client_updated_at']);
            // Perform insertion/update if client_updated_at is newer or doesn't exist
            if (!$existing || $existing->client_updated_at < $clientUpdatedAt) {
                SyncRecord::updateOrCreate(
                    ['id' => $rec['id']],
                    [
                        'cloud_id' => $cloud_id,
                        'encrypted_payload' => $rec['encrypted_payload'],
                        'is_deleted' => $rec['is_deleted'] ?? false,
                        'client_updated_at' => $clientUpdatedAt
                    ]
                );
            }

            $savedIds[] = $rec['id'];

            // Update active count
            $activeCount = SyncRecord::where('cloud_id', $cloud_id)->where('is_deleted', false)->count();
        }

        // Limit deleted records count to N to respect the 2N storage limit
        $deletedCount = SyncRecord::where('cloud_id', $cloud_id)->where('is_deleted', true)->count();
        if ($deletedCount > $maxTotalRecords) {
            $excessCount = $deletedCount - $maxTotalRecords;
            $toDeleteIds = SyncRecord::where('cloud_id', $cloud_id)
                ->where('is_deleted', true)
                ->orderBy('client_updated_at', 'asc')
                ->limit($excessCount)
                ->pluck('id');
            SyncRecord::destroy($toDeleteIds);
        }

        // Refresh limits metadata
        $limits = $this->getLimits($account);

        return response()->json([
            'status' => 'success',
            'saved_ids' => $savedIds,
            'skipped_ids' => $skippedIds,
            'account' => $limits
        ]);
    }

    public function deleteRange(Request $request, $cloud_id)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);
        
        $count = SyncRecord::where('cloud_id', $cloud_id)
            ->whereBetween('client_updated_at', [$validated['start_date'], $validated['end_date']])
            ->update([
                'is_deleted' => true,
                'client_updated_at' => now()
            ]);
            
        return response()->json([
            'status' => 'success',
            'updated_count' => $count
        ]);
    }

    public function clearAll(Request $request, $cloud_id)
    {
        $count = SyncRecord::where('cloud_id', $cloud_id)
            ->update([
                'is_deleted' => true,
                'client_updated_at' => now()
            ]);
            
        return response()->json([
            'status' => 'success',
            'updated_count' => $count
        ]);
    }
}
