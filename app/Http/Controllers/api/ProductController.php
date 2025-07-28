<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\VendorLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;  // Import the Validator facade

class    ProductController extends Controller
{

    public function getProductDetails()
    {
        // Find the product by ID with related data
        $product = Product::with([
            'category',                  // Load category details
            'subcategory',               // Load subcategory details
            'images',                    // Load product images
            'addons',                    // Load product addons
            'addons.addonImages',
            'productSizes',
            'vendor'                // Load product sizes
        ])->get();

        // Check if the product exists
        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Return the product details as JSON
        return response()->json([
            'product' => $product
        ]);
    }
  
}
