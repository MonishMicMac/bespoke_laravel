<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\AppBanner;
use Illuminate\Http\Request;
use App\Models\DesignerWishlist;
use App\Models\UserFavourites;
use App\Models\UserCart;


class AppBannerController extends Controller
{
    public function homepageview(Request $request)
    {
        // Base URL for images
        $imgbase_path = "http://3.7.112.78/bespoke/storage/app/public/";

        $userId = $request->user_id;

        // Retrieve all banners
        $banners = AppBanner::select('id', 'img_path', 'type', 'navigate', 'searchfield_id', 'searchfield_text')
            ->where('action', '0')
            ->get();

        // Check if banners data exists
        if ($banners->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No data found',
                'data' => []
            ], 404);
        }

        // Add base URL to img_path and check liked status
        $banners = $banners->map(function ($banner) use ($imgbase_path, $userId) {
            $banner->img_path = $imgbase_path . $banner->img_path;
            $banner->iswishlisted = false; // Default value
            $banner->iscarted = false; 

            if ($userId) {
                if ($banner->navigate == 2) {
                    // Check if user liked the designer
                    $banner->iswishlisted = DesignerWishlist::where('user_id', $userId)
                        ->where('designer_id', $banner->searchfield_id)
                        ->exists();

                     
                } elseif ($banner->navigate == 1) {
                    // Check if user liked the product
                    $banner->iswishlisted = UserFavourites::where('user_id', $userId)
                        ->where('product_id', $banner->searchfield_id)
                        ->exists();

                        $banner->iscarted = UserCart::where('user_id', $userId)
                        ->where('product_id', $banner->searchfield_id)
                        ->exists();
                        
                }
            }

            return $banner;
        });

        // Return all data
        return response()->json([
            'status' => 'true',
            'message' => 'Data Retrieved Successfully',
            'data' => $banners
        ], 200);
    }
}
