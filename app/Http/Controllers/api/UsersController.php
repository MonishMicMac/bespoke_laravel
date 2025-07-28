<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;  // Import the Validator facade
use Illuminate\Support\Facades\Mail;

class UsersController extends Controller
{

    public function view($id)
    {
        // Find the user by ID
        $user = UserLogin::find($id);

        // Check if the user exists
        if (!$user) {
            return response()->json(['status' => 'false', 'message' => 'User not found'], 404);
        }

        return response()->json([
            'status' => 'true',
            'message' => 'User details retrieved successfully',
            'data' => [[
                'id' => $user->id,
                'email' => $user->email,
                'username' => $user->username,
                'mobile' => $user->mobile,
                'otp' => $user->otp,
                'address' => $user->address,
                'pincode' => $user->pincode,
                'c_date' => $user->c_date,
                'action' => $user->action,
                'img_path' => $user->img_path // Return full image URL
            ]]
        ], 200);
    }


    public function store(Request $request)
    {

        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:255',
            'mobile' => 'required|string|max:15',
            'email' => 'required|email',
        ]);

        // If validation fails, return errors
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ]); // 422 Unprocessable Entity for validation errors
        }

        $existingUserByEmail = UserLogin::where('email', $request->email)
            ->whereNull('password')
            ->first();

        if ($existingUserByEmail) {
            // Update the mobile number and generate a new OTP
            $otp = rand(100000, 999999); // Generate OTP
            $existingUserByEmail->username = $request->username;
            $existingUserByEmail->mobile = $request->mobile; // Update the mobile number
            $existingUserByEmail->otp = $otp;
            $existingUserByEmail->save();

            // Send OTP via email
            $this->sendOtpEmail($existingUserByEmail->email, $otp);

            return response()->json([
                'status' => 'true',
                'message' => 'Mobile number updated and OTP sent to your email.',
                'data' => [
                    'id' => $existingUserByEmail->id,
                    'username' => $existingUserByEmail->username,
                    'mobile' => $existingUserByEmail->mobile,
                    'email' => $existingUserByEmail->email,
                    'otp' => "" . $otp, // Explicitly include OTP in the response
                ]
            ], 200);
        }


        // Check if the mobile number already exists
        $existingUserByMobile = UserLogin::where('mobile', $request->mobile)->first();


        // If the user already exists and has a password set
        if ($existingUserByMobile && !empty($existingUserByMobile->password)) {
            return response()->json([
                'status' => 'false',
                'message' => 'Account already exists with a password.',
            ], 200);
        }

        // If the user exists but doesn't have a password (update OTP)
        if ($existingUserByMobile) {
            $otp = rand(100000, 999999); // Generate OTP
            $existingUserByMobile->email = $request->email;
            $existingUserByMobile->username = $request->username;
            $existingUserByMobile->otp = $otp;
            $existingUserByMobile->save();

            // Send OTP via email
            $this->sendOtpEmail($request->email, $otp);

            return response()->json([
                'status' => 'true',
                'message' => 'OTP has been updated and sent to your email.',
                'otp' => $otp, // Optional: Remove OTP in production for security reasons
            ], 200);
        }

        $otp = rand(100000, 999999); // Generate OTP
        $user = new UserLogin();
        $user->username = $request->username;
        $user->mobile = $request->mobile;
        $user->email = $request->email;
        $user->otp = $otp; // Save OTP
        $user->save();

        // Send OTP via email
        $this->sendOtpEmail($request->email, $otp);

        // Add OTP to user object for response
        $user->otp = $otp; // You can explicitly add OTP here (even though it was already saved)

        // Return the newly created user along with OTP in data
        return response()->json([
            'status' => 'true',
            'message' => 'User created successfully',
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'otp' => "" . $user->otp, // Explicitly add OTP to response
            ]
        ]);
    }


    public function update(Request $request, $id)
    {
        // Find the user by ID
        $user = UserLogin::find($id);

        // Check if the user exists
        if (!$user) {
            return response()->json(['status' => 'false', 'message' => 'User not found']);
        }

        // Initialize validation rules
        $validationRules = [];

        if ($request->has('email')) {
            $validationRules['email'] = 'required|email|unique:user_login,email,' . $id;
        }

        if ($request->has('password')) {
            $validationRules['password'] = 'required|string|min:8';
        }

        if ($request->has('mobile')) {
            $validationRules['mobile'] = 'required|string|max:15|unique:user_login,mobile,' . $id;
        }

        // Perform validation
        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ]);
        }

        // Update fields if provided
        if ($request->has('email')) {
            $user->email = $request->email;
        }

        if ($request->has('password')) {
            $user->password = $request->password;
        }

        if ($request->has('username')) {
            $user->username = $request->username;
        }

        if ($request->has('mobile')) {
            $user->mobile = $request->mobile;
        }

        if ($request->has('otp')) {
            $user->otp = $request->otp;
        }

        if ($request->has('address')) {
            $user->address = $request->address;
        }

        if ($request->has('pincode')) {
            $user->pincode = $request->pincode;
        }

        if ($request->has('c_date')) {
            $user->c_date = $request->c_date;
        }

        if ($request->has('action')) {
            $user->action = $request->action;
        }

        // Handle base64 image upload
        if ($request->has('image')) {
            $imageData = $request->image;

            // Check if base64 string contains "data:image/"
            if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $matches)) {
                $imageType = $matches[1]; // Extract image type (png, jpg, etc.)
                $imageData = substr($imageData, strpos($imageData, ',') + 1); // Remove metadata
                $imageData = base64_decode($imageData); // Decode the base64 data

                // Validate if decoding was successful
                if ($imageData === false) {
                    return response()->json(['status' => 'false', 'message' => 'Invalid base64 image format'], 400);
                }

                // Generate unique image name
                $imageName = 'user_' . $id . '_' . time() . '.' . $imageType;
                $imagePath = public_path('uploads/users/');

                // Ensure directory exists
                if (!file_exists($imagePath)) {
                    mkdir($imagePath, 0777, true);
                }

                // Save the image
                file_put_contents($imagePath . $imageName, $imageData);

                // Store image URL in database
                $user->img_path = url('uploads/users/' . $imageName);
            } else {
                return response()->json(['status' => 'false', 'message' => 'Invalid image format'], 400);
            }
        }

        // Save the updated user
        $user->save();

        return response()->json(['status' => 'true', 'message' => 'User updated successfully', 'data' => [$user]], 200);
    }




    public function login(Request $request)
    {

        $user_validate = UserLogin::where('mobile', $request->mobile)->where('password', $request->password)->first();
        // dd($user_validate);
        if ($user_validate) {
            if ($request->has('fcm_token') && !empty($request->fcm_token)) {
                $user_validate->fcm = $request->fcm_token;
                $user_validate->save();
            }
            return response()->json(['status' => 'true', 'message' => 'User Login successfully', 'data' => $user_validate]);
        } else {
            return response()->json(['status' => 'false', 'message' => 'User Login Invalid']);
        }
    }

    public function sendOtpForUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),

            ]);
        }

        $user = UserLogin::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['status' => 'false', 'message' => 'User not found']);
        }

        $otp = random_int(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::raw("Your OTP is: $otp. It is valid for 10 minutes.", function ($message) use ($user) {
            $message->to($user->email)
                ->subject('Password Reset OTP');
        });

        return response()->json(['status' => 'true', 'message' => 'OTP sent to email successfully', 'otp' => "" . $otp], 200);
    }

    public function verifyOtpAndResetPasswordForUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'new_password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),

            ]);
        }

        $user = UserLogin::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['status' => 'false', 'message' => 'User not found']);
        }


        $user->password = $request->new_password; // Use bcrypt for password hashing
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->save();

        return response()->json(['status' => 'true', 'message' => 'Password reset successfully'], 200);
    }

    public function changePasswordForUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ]);
        }

        $user = UserLogin::where('email', $request->email)->first();

        if (!$user) {
            return response()->json(['status' => 'false', 'message' => 'User not found']);
        }

        if ($request->old_password == $user->password) {
            return response()->json(['status' => 'false', 'message' => 'Old password is incorrect']);
        }

        $user->password = $request->new_password; // Use bcrypt for hashing the password
        $user->save();

        return response()->json(['status' => 'true', 'message' => 'Password changed successfully'], 200);
    }
    public function sendmail(Request $request)
    {
        // Validate email input
        $request->validate([
            'email' => 'required|email'
        ]);

        $email = $request->email;

        // Generate a random 6-digit OTP
        $otp = rand(100000, 999999);

        // Send the OTP email
        $this->sendOtpEmail($email, $otp);

        // Return the OTP in the response
        return response()->json([
            'status' => 'true',
            'message' => 'OTP sent successfully',
            'otp' => $otp
        ]);
    }


    protected function sendOtpEmail($email, $otp)
    {


        $data = [
            'otp' => $otp,
        ];

        Mail::raw("Your OTP is: $otp. It is valid for 10 minutes.", function ($message) use ($email) {
            $message->to($email)
                ->subject('Password Reset OTP');
        });
    }
}
