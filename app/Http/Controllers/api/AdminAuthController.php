<?php

namespace App\Http\Controllers\api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller; // <-- Make sure this line is added
use App\Models\Admin;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
     
        // Validate input
        $request->validate([
            'name' => 'required',
            'password' => 'required',
        ]);

        // Find admin
        $admin = Admin::where('name', $request->name)
                      ->where('action', '0')
                      ->where('password', $request->password)
                      ->first();

        if (!$admin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid username or password',
            ], 401);
        }

        // Return JSON response
        return response()->json([
            'status' => 'success',
            'message' => 'Login successful',
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
            ]
        ], 200);
    }

    public function logout()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Logout successful'
        ], 200);
    }
}
