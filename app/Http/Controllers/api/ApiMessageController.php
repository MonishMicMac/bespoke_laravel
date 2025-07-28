<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Events\MessageSent;
use App\Models\Message;


class ApiMessageController extends Controller
{
    public function sendMessage(Request $request)
    {
        $message = new Message();
        $message->content = $request->input('content');
        $message->sender_id = $request->input('sender_id');
        $message->receiver_id = $request->input('receiver_id');
        $message->sender_role = $request->input('sender_role'); // 'user' or 'vendor'
        $message->save();

        event(new MessageSent($message));

        return response()->json(['status' => 'Message Sent!', 'message' => $message]);
    }

    public function getMessages()
    {
        $messages = Message::all();
        return response()->json($messages);
    }

    public function getChatMessages(Request $request)
    {
        $senderId = $request->input('sender_id');
        $receiverId = $request->input('receiver_id');

        $messages = Message::where(function ($query) use ($senderId, $receiverId) {
            $query->where('sender_id', $senderId)
                  ->where('receiver_id', $receiverId);
        })->orWhere(function ($query) use ($senderId, $receiverId) {
            $query->where('sender_id', $receiverId)
                  ->where('receiver_id', $senderId);
        })->get();

        return response()->json($messages);
    }
}
