<?php

namespace App\Jobs;

use App\Models\Message;
use App\Events\MessageReceived;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProcessAndBroadcastMessage implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    public int $messageId;

    public function __construct(int $messageId)
    {
        $this->messageId = $messageId;
    }

    public function handle()
    {
        $message = Message::find($this->messageId);
        if (! $message) {
            return;
        }

        // Processing: sanitize and append metadata
        $clean = strip_tags($message->message);
        $meta = [
            'length' => mb_strlen($clean),
            'processed_at' => now()->toDateTimeString(),
        ];

        $message->update([
            'message' => $clean,
            'meta' => $meta,
        ]);

        // Broadcast the processed message via event:
        broadcast(new MessageReceived($message))->toOthers();
    }
}
