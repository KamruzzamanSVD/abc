<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function index()
    {
        $users = User::where('id', '!=', auth()->id())->get();
        return view('chat', compact('users'));
    }

    public function store(Request $request)
    {
        // Save message
        $chat = new Message();
        $chat->sender_id = auth()->id();           // Better field name
        $chat->receiver_id = $request->receiver_id;
        $chat->message = $request->message;
        $chat->save();

        // Fire Event (MUST send $receiver_id)
        // broadcast(new MessageSent($chat, $request->receiver_id))->toOthers();
        broadcast(new MessageSent($chat))->toOthers();


        return response()->json([
            'status'  => 'Message Sent',
            'message' => $chat
        ]);
    }

    public function getUsers()
    {
        $users = User::where('id', '!=', auth()->id())->get();
        return response()->json($users);
    }

    public function getMessages($id)
    {
        $authId = auth()->id();

        $messages = Message::where(function($q) use ($authId, $id) {
                $q->where('sender_id', $authId)->where('receiver_id', $id);
            })
            ->orWhere(function($q) use ($authId, $id) {
                $q->where('sender_id', $id)->where('receiver_id', $authId);
            })
            ->orderBy('id', 'ASC')
            ->get();

        return response()->json($messages);
    }

}
