<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;

class ChatController extends Controller
{
    protected $firestore;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firestore = $firebaseService->getFirestore();
    }

    // Store message
    public function store(Request $request)
    {
        $chatRef = $this->firestore->collection('chats')->document($request->input('chat_id'));
        $messageRef = $chatRef->collection('messages')->add([
            'sender_id' => $request->input('sender_id'),
            'receiver_id' => $request->input('receiver_id'),
            'message' => $request->input('message'),
            'timestamp' => now()
        ]);

        return response()->json(['message' => 'Message stored successfully', 'id' => $messageRef->id]);
    }

    // Retrieve messages
    public function getMessages($chat_id)
    {
        $chatRef = $this->firestore->collection('chats')->document($chat_id)->collection('messages')->documents();

        $messages = [];
        foreach ($chatRef as $doc) {
            $messages[] = $doc->data();
        }

        return response()->json($messages);
    }
}
