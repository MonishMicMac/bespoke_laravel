<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\DesignerWishlist;
use App\Models\VendorLogin;


use Illuminate\Http\Request;


class DesignerWishlistController extends Controller
{
    public function addToWishlist(Request $request)
    {
        $userId = $request->user_id; // Assuming user_id is passed in the request
        $designerId = $request->vendor_id;

        // Check if the designer exists and if it's actually a designer (vendor_type = 2)
        $checkingDesigner = VendorLogin::where('id', $designerId)->first();

        // if (!$checkingDesigner || $checkingDesigner->vendor_type == '1') {
        //     return response()->json([
        //         'status' => 'false',
        //         'message' => 'This is not a Designer'
        //     ]);
        // }

        // Check if the shop is active
        // if ($checkingDesigner->action == '1') {
        //     return response()->json([
        //         'status' => 'false',
        //         'message' => 'This designer is not active'
        //     ]);
        // }

        // Check if the shop is approved
        // if ($checkingDesigner->approval_status == '0') {
        //     return response()->json([
        //         'status' => 'false',
        //         'message' => 'This designer is not approved'
        //     ]);
        // }

        // Check if the designer is already in the wishlist
        $existingWishlistItem = DesignerWishlist::where('user_id', $userId)
            ->where('designer_id', $designerId)
            ->first();

        if ($existingWishlistItem) {
            return response()->json([
                'status' => 'true',
            'message' => 'This added successfully'
            ]);
        }

        // Add the designer to the wishlist
        $wishlist = new DesignerWishlist();
        $wishlist->user_id = $userId;
        $wishlist->designer_id = $designerId;
        $wishlist->save();

        return response()->json([
            'status' => 'true',
            'message' => 'This added successfully'
        ]);
    }

    public function removeFromWishlist(Request $request)
{
    $userId = $request->user_id; // Assuming user_id is passed in the request
    $designerId = $request->vendor_id;

    // Check if the designer exists in the wishlist for the user
    $wishlistItem = DesignerWishlist::where('user_id', $userId)
        ->where('designer_id', $designerId)
        ->first();

    if (!$wishlistItem) {
        return response()->json([
            'status' => 'false',
            'message' => 'This designer is not in the wishlist'
        ]);
    }

    // Remove the designer from the wishlist
    $wishlistItem->delete();

    return response()->json([
        'status' => 'true',
        'message' => 'This designer removed successfully from the wishlist'
    ]);
}

}
