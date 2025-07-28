<?php

namespace App\Http\Controllers\Api;


use Illuminate\Http\Request;
use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;
use App\Models\UserLogin;
use App\Models\VendorLogin;

use Illuminate\Support\Facades\Validator;

class FirebaseController extends Controller
{
    public function userupdatefcm(Request $request)
    {
        // Validate the request
        $request->validate([
            'fcm' => 'required|string',
            'user_id' => 'required|string',
        ]);

        $fcm = $request->input('fcm');
        $user_id = $request->input('user_id');

        // Find the user by ID
        $user_detail = UserLogin::where('id', $user_id)->first();

        if (!$user_detail) {
            return response()->json([
                'status' => 'false',
                'message' => 'User not found',
            ], 200);
        }

        // Update the FCM token
        $user_detail->fcm = $fcm;
        $user_detail->save();

        return response()->json([
            'success' => 'true',
            'message' => 'FCM token updated successfully',
        ], 200);
    }

    public function sendNotification(Request $request)
    {
        // Validate the request
        $request->validate([
            'sender_type' => 'required|string',
            'message' => 'required|string',
            'sender_id' => 'required|string',
            'receiver_id' => 'required|string',
            'time' => 'required|string',
        ]);



        $sender_type = $request->input('sender_type');
        $sender_id = $request->input('sender_id');
        $message = $request->input('message');
        $time = $request->input('time');
        $receiver_id = $request->input('receiver_id');

        if ($sender_type == 'user') {
            $user_detail = UserLogin::where('id', $sender_id)->first();
            $vendor_detail = VendorLogin::where('id', $receiver_id)->first();
            $senderName = $user_detail->username;
            $senderimageUrl = $user_detail->img_path;
            $deviceToken = $vendor_detail->fcm;
        } else {
            $user_detail = UserLogin::where('id', $receiver_id)->first();
            $vendor_detail = VendorLogin::where('id', $sender_id)->first();

            $senderName = $vendor_detail->shop_name;
            $senderimageUrl = "http://3.7.112.78/bespoke/public/" . $vendor_detail->img_path;
            $deviceToken = $user_detail->fcm;
        }

        $serviceAccountPath = storage_path('firebase/firebase-private-key.json');
        $accessToken = $this->getAccessToken($serviceAccountPath);
        $projectId = $this->getProjectId($serviceAccountPath);
        $fcmUrl = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $notificationData = [
            "message" => [
                "token" => $deviceToken,
                // "notification" => [
                //     "title" => $senderName,
                //     "body" => $message,
                //     "image" => $imageUrl // Sender's profile picture
                // ],
                "data" => [
                    "sender_name" => $senderName,
                    "message" => $message,
                    "time" => $time,
                    "sender_image" => $senderimageUrl,
                    "click_action" => "FLUTTER_NOTIFICATION_CLICK"
                ]
            ]
        ];

        $response = Http::withToken($accessToken)
            ->withHeaders(["Content-Type" => "application/json"])
            ->post($fcmUrl, $notificationData);

        return response()->json([
            "message" => "Notification sent",
            "response" => $response->json()
        ]);
    }


    private function getAccessToken($serviceAccountPath)
    {
        $client = new GoogleClient();
        $client->setAuthConfig($serviceAccountPath);
        $client->addScope("https://www.googleapis.com/auth/firebase.messaging");
        $client->refreshTokenWithAssertion();
        return $client->getAccessToken()["access_token"];
    }

    private function getProjectId($serviceAccountPath)
    {
        // Read JSON file and extract project_id
        $jsonData = json_decode(file_get_contents($serviceAccountPath), true);
        return $jsonData['project_id'] ?? 'bespoke-a395a';
    }
}
