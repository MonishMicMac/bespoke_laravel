<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\ShopWishlist;
use App\Models\VendorLogin;
use Illuminate\Http\Request;

class ShopWishlistController extends Controller
{
    public function addToShopWishlist(Request $request)
    {
        $userId = $request->user_id;
        $shopId = $request->shop_id;

        // Check if the shop exists and if it's actually a shop (vendor_type = 1)
        $checkingShop = VendorLogin::where('id', $shopId)->first();

        if (!$checkingShop || $checkingShop->vendor_type == '2') {
            return response()->json([
                'status' => 'false',
                'message' => 'This is not a shop'
            ]);
        }

        // Check if the shop is active
        if ($checkingShop->action == '1') {
            return response()->json([
                'status' => 'false',
                'message' => 'This shop is not active'
            ]);
        }

        // Check if the shop is approved
        if ($checkingShop->approval_status == '0') {
            return response()->json([
                'status' => 'false',
                'message' => 'This shop is not approved'
            ]);
        }

        // Check if the shop is already in the user's wishlist
        $existingWishlistItem = ShopWishlist::where('user_id', $userId)
            ->where('shop_id', $shopId)
            ->exists(); // Using `exists()` is more efficient than `first()`

        if ($existingWishlistItem) {
            return response()->json([
                'status' => 'false',
                'message' => 'This shop is already in your wishlist.'
            ]);
        }

        // Add the shop to the wishlist
        ShopWishlist::create([
            'user_id' => $userId,
            'shop_id' => $shopId
        ]);

        return response()->json([
            'status' => 'true',
            'message' => 'Shop added to your wishlist successfully.'
        ]);
    }
}
