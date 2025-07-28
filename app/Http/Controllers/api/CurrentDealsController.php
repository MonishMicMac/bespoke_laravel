<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\CurrentDeals;
use App\Models\Product;
use App\Models\UserFavourites;
use App\Models\UserCart;


use Illuminate\Http\Request;

class CurrentDealsController extends Controller
{
    // public function currentdealsview(Request $request)
    // {
    //     $imagebaseurl = "http://3.7.112.78/bespoke/public";

    //     $userId = $request->user_id;


    //     // Fetch current deals with product details
    //     $currentdealsview = CurrentDeals::select(
    //         'current_deals.id',
    //         'current_deals.name',
    //         'current_deals.product_id',
    //         'products.product_name',
    //         'products.main_image',
    //         'products.category',
    //         'products.subcategory',
    //         'products.actual_price',
    //         'products.offer_price'
    //     )
    //         ->where('current_deals.action', '0')
    //         ->leftJoin('products', 'current_deals.product_id', '=', 'products.id') // Join with the products table
    //         ->get();

    //     if ($currentdealsview->isEmpty()) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'No Current Deals Found',
    //             'data' => []
    //         ]);
    //     }

    //     // Add base URL to the product main image only
    //     $currentdealsview = $currentdealsview->map(function ($currentdeal) use ($imagebaseurl) {

    //         $currentdeal->iswishlisted = false; // Default value
    //         $currentdeal->iscarted = false; 


    //         if ($currentdeal) {

    //                 // Check if user liked the product
    //                 $currentdeal->iswishlisted = UserFavourites::where('user_id', $userId)
    //                     ->where('product_id', $currentdeal->product_id)
    //                     ->exists();

    //                     $currentdeal->iscarted = UserCart::where('user_id', $userId)
    //                     ->where('product_id', $currentdeal->product_id)
    //                     ->exists();


    //         }
    //         // Add base URL to the product main image (if exists)
    //         if (!empty($currentdeal->main_image)) {
    //             $currentdeal->main_image = $imagebaseurl . $currentdeal->main_image;
    //         }

    //         return $currentdeal;
    //     });

    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Data Retrieved Successfully',
    //         'data' => $currentdealsview
    //     ]);
    // }


    public function currentdealsview(Request $request)
    {
        $imagebaseurl = "http://3.7.112.78/bespoke/public/";

        $userId = $request->user_id;

        // Fetch current deals with product details
        // $currentdealsview = CurrentDeals::select(
        //     'current_deals.id',
        //     'current_deals.name',
        //     'current_deals.product_id',
        //     'products.product_name',
        //     'products.main_image',
        //     'products.category',
        //     'products.subcategory',
        //     'products.actual_price',
        //     'products.offer_price'
        // )
        //     ->where('current_deals.action', '0')
        //     ->leftJoin('products', 'current_deals.product_id', '=', 'products.id') // Join with the products table
        //     ->leftJoin('categories', 'products.category', '=', 'categories.id') // Join with the products table
        //     ->leftJoin('subcategories', 'products.subcategory', '=', 'subcategories.id') // Join with the products table
        //     ->get();

        $currentdealsview = CurrentDeals::select(
            'current_deals.id',
            'current_deals.name',
            'current_deals.product_id',
            'products.product_name',
            'products.main_image',
            'categories.name AS category', // Use alias to avoid conflict
            'subcategories.name AS subcategory', // Use alias to avoid conflict
            'products.actual_price',
            'products.offer_price'
        )
            ->where('current_deals.action', '0')
            ->leftJoin('products', 'current_deals.product_id', '=', 'products.id') // Join with products
            ->leftJoin('categories', 'products.category', '=', 'categories.id') // Join with categories
            ->leftJoin('subcategories', 'products.subcategory', '=', 'subcategories.id') // Join with subcategories
            ->get();



        if ($currentdealsview->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Current Deals Found',
                'data' => []
            ]);
        }

        // Add base URL to the product main image & check wishlisted/carted status
        $currentdealsview = $currentdealsview->map(function ($currentdeal) use ($imagebaseurl, $userId) {
            $currentdeal->iswishlisted = false; // Default value
            $currentdeal->iscarted = false;

            if ($userId) {
                // Check if user liked the product
                $currentdeal->iswishlisted = UserFavourites::where('user_id', $userId)
                    ->where('product_id', $currentdeal->product_id)
                    ->exists();

                // Check if product is in the cart
                $currentdeal->iscarted = UserCart::where('user_id', $userId)
                    ->where('product_id', $currentdeal->product_id)
                    ->exists();
            }

            // Add base URL to the product main image (if exists)
            if (!empty($currentdeal->main_image)) {
                $currentdeal->main_image = $imagebaseurl . ltrim($currentdeal->main_image, '/'); // Ensure proper URL formatting
            }

            return $currentdeal;
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Data Retrieved Successfully',
            'data' => $currentdealsview
        ]);
    }
}
