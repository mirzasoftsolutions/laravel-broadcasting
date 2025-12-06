<?php


namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;
use App\Jobs\ProcessAndBroadcastMessage;
use GrahamCampbell\ResultType\Success;

class MessageController extends Controller
{
    public function store(Request $request)
    {
        // echo "Success";
        $data = $request->validate([
            'sender_id' => 'required|integer',
            'message' => 'required|string|max:2000',
        ]);

        // Store raw message
        $message = Message::create([
            'sender_id' => $data['sender_id'],
            'message' => $data['message'],
            'meta' => null,
        ]);

        // Dispatch job to process (queued)
        ProcessAndBroadcastMessage::dispatch($message->id);

        return response()->json([
            'id' => $message->id,
            'status' => 'queued'
        ], 201);
    }
}
