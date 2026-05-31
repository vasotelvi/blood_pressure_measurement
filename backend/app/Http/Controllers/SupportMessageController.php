<?php

namespace App\Http\Controllers;

use App\Models\CloudAccount;
use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SupportMessageController extends Controller
{
    public function fetch(Request $request)
    {
        $request->validate([
            'cloud_id' => 'required|string',
        ]);

        $account = CloudAccount::where('cloud_id', $request->cloud_id)->first();
        if (!$account) {
            return response()->json([])
                ->header('X-Daily-Message-Limit', 10)
                ->header('X-Messages-Today', 0);
        }

        $messages = SupportMessage::where('cloud_account_id', $account->id)
            ->orderBy('created_at', 'asc')
            ->get(['sender_role', 'message', 'created_at']);

        // Mark admin messages as read
        SupportMessage::where('cloud_account_id', $account->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messagesToday = SupportMessage::where('cloud_account_id', $account->id)
            ->where('sender_role', 'user')
            ->whereDate('created_at', Carbon::today())
            ->count();

        $limit = $account->max_daily_messages ?? 10;

        return response()->json($messages)
            ->header('X-Daily-Message-Limit', $limit)
            ->header('X-Messages-Today', $messagesToday);
    }

    public function unread(Request $request)
    {
        $request->validate(['cloud_id' => 'required|string']);
        $account = CloudAccount::where('cloud_id', $request->cloud_id)->first();
        if (!$account) {
            return response()->json(['unread' => 0]);
        }

        $count = SupportMessage::where('cloud_account_id', $account->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->count();

        return response()->json(['unread' => $count]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'cloud_id' => 'required|string',
            'message' => 'required|string|max:1000',
        ]);

        $account = CloudAccount::firstOrCreate(
            ['cloud_id' => $request->cloud_id],
            ['role' => 'free']
        );
        $account->update(['ticket_status' => 'open']);

        // Daily limit check
        $messagesToday = SupportMessage::where('cloud_account_id', $account->id)
            ->where('sender_role', 'user')
            ->whereDate('created_at', Carbon::today())
            ->count();

        $limit = $account->max_daily_messages ?? 10;

        if ($messagesToday >= $limit) {
            return response()->json(['error' => "Daily message limit reached ({$limit}/day)."], 429);
        }

        $msg = SupportMessage::create([
            'cloud_account_id' => $account->id,
            'sender_role' => 'user',
            'message' => $request->message,
        ]);

        $adminEmail = config('mail.admin_email');
        if ($adminEmail) {
            try {
                Mail::raw("New message from {$account->cloud_id}:\n\n{$request->message}\n\nReply in admin panel: " . url("/admin/support/{$account->id}"), function ($message) use ($adminEmail) {
                    $message->to($adminEmail)->subject('BP Tracker: New Support Message');
                });
            } catch (\Exception $e) {
                \Log::error('Mail sending failed: ' . $e->getMessage(), ['exception' => $e]);
            }
        }

        return response()->json($msg);
    }
}
