<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\VendorLogin;
use App\Models\UserLogin;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function banUnbanUser(Request $request)
    {

        
        // Validate input
        $request->validate([
            'user_id' => 'required|integer|exists:user_login,id',
            'is_banned' => 'required|in:0,1',    // 0 = allowed, 1 = banned
            'banned_remarks' => 'nullable|string|max:255'
        ]);

        // Find user
        $user = UserLogin::find($request->user_id);

        // Update fields
        $user->is_banned = (string) $request->is_banned;
        $user->banned_remarks = $request->banned_remarks;
        $user->save();

        // Status text
        $statusText = $user->is_banned === "1" ? "User Banned" : "User Unbanned";

        return response()->json([
            'status' => true,
            'message' => $statusText,
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'is_banned' => $user->is_banned,
                'banned_remarks' => $user->banned_remarks
            ]
        ], 200);
    }
    public function banUnbanVendor(Request $request)
    {


        // Validate input
        $request->validate([
            'vendor_id' => 'required|integer|exists:vendor_login,id',
            'is_banned' => 'required|in:0,1',    // 0 = allowed, 1 = banned
            'banned_remarks' => 'nullable|string|max:255'
        ]);

        // Find user
        $vendor = VendorLogin::find($request->vendor_id);

        // Update fields
        $vendor->is_banned = (string) $request->is_banned;
        $vendor->banned_remarks = $request->banned_remarks;
        $vendor->save();

        // Status text
        $statusText = $vendor->is_banned === "1" ? "Vendor Banned" : "Vendor Unbanned";

        return response()->json([
            'status' => true,
            'message' => $statusText,
            'data' => [
                'id' => $vendor->id,
                'username' => $vendor->username,
                'email' => $vendor->email,
                'mobile' => $vendor->mobile_no,
                'is_banned' => $vendor->is_banned,
                'banned_remarks' => $vendor->banned_remarks
            ]
        ], 200);
    }
}
