<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Models\Message;

class MessageSent implements ShouldBroadcast
{
    public $message;

    public function __construct(Message $message)
    {
        $this->message = $message;
    }

    public function broadcastOn()
    {
        // return new PrivateChannel('chat.' . $this->receiver_id);
        return new PrivateChannel('chat.' . $this->message->receiver_id);
    }

    public function broadcastAs()
    {
        return 'MessageSent';
    }

    public function broadcastWith()
    {
        return [
            'message' => [
                'id'          => $this->message->id,
                'message'     => $this->message->message,
                'sender_id'   => $this->message->sender_id,
                'receiver_id' => $this->message->receiver_id,
            ]
        ];
    }
}
