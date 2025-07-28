<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\UserFavourites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;  // Import the Validator facade
use \App\Models\UserLogin;
use App\Models\Product;
use App\Models\ProductSize;
class FavouritesController extends Controller
{

   
    public function addfavorite(Request $request)
    {
        // Validation rules
        $rules = [
            'user_id' => 'required|exists:user_login,id',
            'product_id' => 'required|exists:products,id',
          
        ];
    
        // Validate the input
        $validator = Validator::make($request->all(), $rules);
    
        // Check if basic validation fails
        if ($validator->fails()) {
            return response()->json([
                'status'=>'false',
                'message' => $validator->errors()->first(),
                
            ], 422);
        }
    
        // Additional checks for user and product action = 1
        $user = UserLogin::where('id', $request->user_id)->where('action', '0')->get();
        $product = Product::where('id', $request->product_id)->where('action', '0')->get();
        $sizeValid =ProductSize::where('product_id', $request->product_id)
                                            ->where('size', $request->size)
                                            ->where('action', '0')
                                            ->get();
    
        if (!$user) {
            return response()->json(['status'=>'false','message' => 'User is invalid or not active.']);
        }
    
        if (!$product) {
            return response()->json(['status'=>'false','message' => 'Product is invalid or not active.']);
        }
    
        if (!$sizeValid) {
            return response()->json(['status'=>'false','message' => 'The selected size is invalid for the specified product.']);
        }
        $favorite = UserFavourites::create([
            'user_id' => $request->user_id,
            'product_id' => $request->product_id,
            'size' => $request->size,
            'action' => '0', // Default action set to 1
        ]);
    
        return response()->json(['status' => 'true', 'message' => 'Favorite added successfully.', 'data' => $favorite]);
    }
    
    public function showFavorite(Request $request)
    {
        // Validate the user_id in the request
        Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
        ]);
    
        // Fetch user favorites with product_id and size
        $userFavorites = UserFavourites::where('action', '0')
            ->where('user_id', $request->user_id)
            ->select('product_id', 'size')
            ->get();
    
        if ($userFavorites->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No favorite products found.',
                'data' => []
            ]);
        }
    
        // Fetch product details for the favorite products with the specific size
        $favoriteProducts = Product::with([
            'category:id,name',
            'subcategory:id,name',
            'images:id,product_id,image_url',
            'addons:id,product_id,name,amount',
            'addons.addonImages:id,addon_id,images',
            'productInfo:id,product_id,details_name,details_value',
            'productSizes' => function ($query) use ($userFavorites) {
                // Filter product sizes to match the user's favorite size
                $query->whereIn('size', $userFavorites->pluck('size'));
            }
        ])
            ->whereIn('id', $userFavorites->pluck('product_id')) // Filter by favorite product IDs
            ->get();
    
        $baseUrl = 'http://3.7.112.78/bespoke/public';
    
        // Format product data
        $favoriteProducts = $favoriteProducts->map(function ($product) use ($userFavorites, $baseUrl) {
            $product->main_image = $product->main_image ? $baseUrl . $product->main_image : null;
    
            $product->images->each(function ($image) use ($baseUrl) {
                $image->image_url = $baseUrl . $image->image_url;
            });
    
            $product->addons->each(function ($addon) use ($baseUrl) {
                $addon->addonImages->each(function ($addonImage) use ($baseUrl) {
                    $addonImage->image_url = $addonImage->images ? $baseUrl . $addonImage->images : null;
                });
            });
    
            // Attach the size from the favorites table
            $favorite = $userFavorites->firstWhere('product_id', $product->id);
            $product->favorite_size = $favorite->size ?? null;
    
            // Only include productSizes that match the favorite size
            $product->productSizes = $product->productSizes->where('size', $favorite->size);
    
            return $product;
        });
    
        return response()->json([
            'status' => 'true',
            'message' => 'Favorite products fetched successfully.',
            'data' => $favoriteProducts
        ]);
    }
    

    public function removeFavorite(Request $request)
{
    // Validation rules
    $rules = [
        'user_id' => 'required|exists:user_login,id',
        'product_id' => 'required|exists:products,id',
      
    ];

    // Validate the input
    $validator = Validator::make($request->all(), $rules);

    // Check if basic validation fails
    if ($validator->fails()) {
        return response()->json([
            'status' => 'false',
            'message' => $validator->errors()->first(),
        ], 200);
    }

    // Check if the favorite exists
    $favorite = UserFavourites::where('user_id', $request->user_id)
                              ->where('product_id', $request->product_id)
                             
                              ->where('action', '0') // Assuming 'action' = 0 means active favorites
                              ->first();

    if (!$favorite) {
        return response()->json([
            'status' => 'false',
            'message' => 'Favorite not found or already removed.',
        ], 200);
    }

    // Remove the favorite
    $favorite->delete();

    return response()->json([
        'status' => 'true',
        'message' => 'Favorite removed successfully.',
    ]);
}

    
}
