<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\SuperSaveDeals;
use Illuminate\Http\Request;
use App\Models\UserFavourites;
use App\Models\UserCart;

class SuperSaveDealsController extends Controller
{
    // public function supersavedealsview()
    // {
    //     $imagebaseurl = "http://3.7.112.78/bespoke/public/supersaverdealsimages/";
    //     $productImageBaseUrl = "http://3.7.112.78/bespoke/public";

    //     // Fetch super save deals with product details
    //     $supersavedealsview = SuperSaveDeals::select(
    //         'super_save_deals.id',
    //         'super_save_deals.name',
    //         'super_save_deals.product_id',
    //         'super_save_deals.title',
    //         'super_save_deals.price',
    //         'super_save_deals.brand_logo',
    //         'products.product_name',
    //         'products.main_image',
    //     )
    //         ->leftJoin('products', 'super_save_deals.product_id', '=', 'products.id') // Join with products table
    //         ->where('super_save_deals.action', '0')
    //         ->get();

    //     if ($supersavedealsview->isEmpty()) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'No Super Save Deals Found',
    //             'data' => []
    //         ]);
    //     }

    //     // Add base URL to brand logo and product images
    //     $supersavedealsview = $supersavedealsview->map(function ($deal) use ($imagebaseurl, $productImageBaseUrl) {
    //         // Add base URL to the brand logo
    //         $deal->brand_logo = $imagebaseurl . $deal->brand_logo;

    //         // Add base URL to the product main image (if it exists)
    //         if (!empty($deal->main_image)) {
    //             $deal->main_image = $productImageBaseUrl . $deal->main_image;
    //         }

    //         return $deal;
    //     });

    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Data Retrieved Successfully',
    //         'data' => $supersavedealsview
    //     ]);
    // }



    public function supersavedealsview(Request $request)
{
    $imagebaseurl = "http://3.7.112.78/bespoke/public/supersaverdealsimages/";
    $productImageBaseUrl = "http://3.7.112.78/bespoke/public/";

    $userId = $request->user_id;

    // Fetch super save deals with product details
    $supersavedealsview = SuperSaveDeals::select(
        'super_save_deals.id',
        'super_save_deals.name',
        'super_save_deals.product_id',
        'super_save_deals.title',
        'super_save_deals.price',
        'super_save_deals.brand_logo',
        'products.product_name',
        'products.main_image'
    )
        ->leftJoin('products', 'super_save_deals.product_id', '=', 'products.id') // Join with products table
        ->where('super_save_deals.action', '0')
        ->get();

    if ($supersavedealsview->isEmpty()) {
        return response()->json([
            'status' => 'false',
            'message' => 'No Super Save Deals Found',
            'data' => []
        ]);
    }

    // Add base URL to brand logo and product images, and check cart & wishlist status
    $supersavedealsview = $supersavedealsview->map(function ($deal) use ($imagebaseurl, $productImageBaseUrl, $userId) {
        // Add base URL to the brand logo
        $deal->brand_logo = $imagebaseurl . ltrim($deal->brand_logo, '/');

        // Add base URL to the product main image (if it exists)
        if (!empty($deal->main_image)) {
            $deal->main_image = $productImageBaseUrl . ltrim($deal->main_image, '/');
        }

        // Default values
        $deal->iswishlisted = false;
        $deal->iscarted = false;

        if ($userId) {
            // Check if product is in the wishlist
            $deal->iswishlisted = UserFavourites::where('user_id', $userId)
                ->where('product_id', $deal->product_id)
                ->exists();

            // Check if product is in the cart
            $deal->iscarted = UserCart::where('user_id', $userId)
                ->where('product_id', $deal->product_id)
                ->exists();
        }

        return $deal;
    });

    return response()->json([
        'status' => 'true',
        'message' => 'Data Retrieved Successfully',
        'data' => $supersavedealsview
    ]);
}

}
