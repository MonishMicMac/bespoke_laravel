<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\ServiceAccount;
use Google\Cloud\Firestore\FirestoreClient;

class FirebaseService
{
    protected $firestore;
    protected $chatCollection;

    public function __construct()
    {
        $factory = (new Factory)
            ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS')))
            ->withDatabaseUri('https://bespoke-a395a.firebaseio.com');

        $this->firestore = $factory->createFirestore()->database();
        $this->chatCollection = $this->firestore->collection('chats');
    }

    public function storeChat($userId, $message)
    {
        $chatDoc = $this->chatCollection->add([
            'user_id'   => $userId,
            'message'   => $message,
            'timestamp' => now()->timestamp,
        ]);

        return $chatDoc->id();
    }
}
