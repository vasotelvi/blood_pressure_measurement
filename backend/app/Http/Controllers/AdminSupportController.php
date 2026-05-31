<?php

namespace App\Http\Controllers;

use App\Models\CloudAccount;
use App\Models\SupportMessage;
use Illuminate\Http\Request;

class AdminSupportController extends Controller
{
    public function index()
    {
        $accounts = CloudAccount::where('ticket_status', 'open')
            ->withCount(['supportMessages as unread_count' => function($q) {
                $q->where('sender_role', 'user')->where('is_read', false);
            }])
            ->with(['supportMessages' => function($q) {
                $q->latest()->limit(1);
            }])
            ->get()
            ->sortByDesc(function($acc) {
                $lastMsg = $acc->supportMessages->first();
                return $lastMsg ? $lastMsg->created_at : $acc->updated_at;
            });
            
        return view('admin.support_list', compact('accounts'));
    }

    public function show($id)
    {
        $account = CloudAccount::findOrFail($id);
        
        SupportMessage::where('cloud_account_id', $id)
            ->where('sender_role', 'user')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = SupportMessage::where('cloud_account_id', $id)
            ->orderBy('created_at', 'asc')
            ->get();
            
        return view('admin_support', compact('account', 'messages'));
    }

    public function close($id)
    {
        CloudAccount::findOrFail($id)->update(['ticket_status' => 'closed']);
        return redirect('/admin/support')->with('success', 'Вопрос закрыт');
    }

    public function reply(Request $request, $id)
    {
        $request->validate([
            'message' => 'required|string',
        ]);

        SupportMessage::create([
            'cloud_account_id' => $id,
            'sender_role' => 'admin',
            'message' => $request->message,
        ]);

        return back()->with('success', 'Reply sent!');
    }
}
