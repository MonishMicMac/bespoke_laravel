<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\WomenWear;
use Illuminate\Http\Request;
use App\Models\UserFavourites;
use App\Models\UserCart;

class WomenWearController extends Controller
{
    // public function womenwearview()
    // {
    //     $brandLogoBaseUrl = "http://3.7.112.78/bespoke/public/womenweartopsellerimages/";
    //     $productImageBaseUrl = "http://3.7.112.78/bespoke/public";

    //     // Fetch women wear with product details
    //     $womenwearview = WomenWear::select(
    //         'women_wear.id',
    //         'women_wear.type',
    //         'women_wear.name',
    //         'women_wear.product_id',
    //         'women_wear.brand_logo',
    //         'products.product_name',
    //         'products.main_image',
    //         'products.actual_price',
    //         'products.offer_price'
    //     )
    //         ->leftJoin('products', 'women_wear.product_id', '=', 'products.id') // Join with products table
    //         ->where('women_wear.action', '0')
    //         ->get();

    //     if ($womenwearview->isEmpty()) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'No Women Wear Found',
    //             'data' => []
    //         ]);
    //     }

    //     // Add base URLs to the brand logo and product images, calculate discount, and sort
    //     $womenwearview = $womenwearview->map(function ($item) use ($brandLogoBaseUrl, $productImageBaseUrl) {
    //         // Add base URL to the brand logo
    //         $item->brand_logo = $brandLogoBaseUrl . $item->brand_logo;

    //         // Add base URL to the product main image (if it exists)
    //         if (!empty($item->main_image)) {
    //             $item->main_image = $productImageBaseUrl . $item->main_image;
    //         }

    //         // Calculate the discount percentage if both prices are available
    //         if (!empty($item->actual_price) && !empty($item->offer_price) && $item->actual_price > 0) {
    //             $item->discount = round((($item->actual_price - $item->offer_price) / $item->actual_price) * 100);
    //         } else {
    //             $item->discount = 0; // No discount if prices are invalid
    //         }

    //         return $item;
    //     })
    //         ->sortByDesc('discount') // Sort by discount in descending order
    //         ->values(); // Reindex the collection after sorting

    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Data retrieved Successfully',
    //         'data' => $womenwearview
    //     ]);
    // }


    public function womenwearview(Request $request)
    {
        $brandLogoBaseUrl = "http://3.7.112.78/bespoke/public/womenweartopsellerimages/";
        $productImageBaseUrl = "http://3.7.112.78/bespoke/public/";

        $userId = $request->user_id;

        // Fetch women wear with product details
        $womenwearview = WomenWear::select(
            'women_wear.id',
            'women_wear.type',
            'women_wear.name',
            'women_wear.product_id',
            'women_wear.brand_logo',
            'products.product_name',
            'products.main_image',
            'products.actual_price',
            'products.offer_price'
        )
            ->leftJoin('products', 'women_wear.product_id', '=', 'products.id') // Join with products table
            ->where('women_wear.action', '0')
            ->get();

        if ($womenwearview->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Women Wear Found',
                'data' => []
            ]);
        }

        // Add base URLs to images, check wishlist & cart status, calculate discount, and sort
        $womenwearview = $womenwearview->map(function ($item) use ($brandLogoBaseUrl, $productImageBaseUrl, $userId) {
            // Add base URL to the brand logo
            $item->brand_logo = $brandLogoBaseUrl . ltrim($item->brand_logo, '/');

            // Add base URL to the product main image (if it exists)
            if (!empty($item->main_image)) {
                $item->main_image = $productImageBaseUrl . ltrim($item->main_image, '/');
            }

            // Calculate the discount percentage if both prices are available
            if (!empty($item->actual_price) && !empty($item->offer_price) && $item->actual_price > 0) {
                $item->discount = round((($item->actual_price - $item->offer_price) / $item->actual_price) * 100);
            } else {
                $item->discount = 0; // No discount if prices are invalid
            }

            // Default values for wishlist & cart
            $item->iswishlisted = false;
            $item->iscarted = false;

            if ($userId) {
                // Check if product is in the wishlist
                $item->iswishlisted = UserFavourites::where('user_id', $userId)
                    ->where('product_id', $item->product_id)
                    ->exists();

                // Check if product is in the cart
                $item->iscarted = UserCart::where('user_id', $userId)
                    ->where('product_id', $item->product_id)
                    ->exists();
            }

            $item->type = '2';
            return $item;
        })
            ->sortByDesc('discount') // Sort by discount in descending order
            ->values(); // Reindex the collection after sorting

        return response()->json([
            'status' => 'true',
            'message' => 'Data Retrieved Successfully',
            'data' => $womenwearview
        ]);
    }
}
