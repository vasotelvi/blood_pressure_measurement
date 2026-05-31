<?php

namespace App\Http\Controllers;

use App\Models\ClientRecord;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function sync(Request $request, $client_user_id)
    {
        $validated = $request->validate([
            'encrypted_payload' => 'required|string',
        ]);

        $record = ClientRecord::updateOrCreate(
            ['client_user_id' => $client_user_id],
            ['encrypted_payload' => $validated['encrypted_payload']]
        );

        return response()->json(['status' => 'success', 'message' => 'Data synced securely.']);
    }

    public function fetch($client_user_id)
    {
        $record = ClientRecord::where('client_user_id', $client_user_id)->first();

        if (!$record) {
            return response()->json(['encrypted_payload' => null], 404);
        }

        return response()->json(['encrypted_payload' => $record->encrypted_payload]);
    }
}
