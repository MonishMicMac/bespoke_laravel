<?php

namespace App\Http\Controllers\api;

use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;
use App\Models\Designer;
use App\Models\VendorLogin;
use App\Models\UserLogin;
use App\Models\Product;
use App\Models\DesignerSpecialities;
use App\Models\DesignerWishlist;
use App\Models\DesignerPortfolio;
use App\Models\UserFavourites;
use App\Models\SaleOrder;
use App\Models\UserCart;

use Illuminate\Support\Facades\Storage;

use Illuminate\Http\Request;

class DesignerController extends Controller
{
    
    public function designerview()
    {

        $imagebaseurl = "http://3.7.112.78/bespoke/public/designerimages/";

        $topdesigner = Designer::select('id', 'designer_id', 'designer_name', 'designer_image', 'designer_title', 'designer_rating')->where('action', '0')->get();
        if ($topdesigner->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Top Designer Found',
                'data' => []
            ]);
        }

        // Add base URL to img_path for each banner
        $topdesigner = $topdesigner->map(function ($topdesigner) use ($imagebaseurl) {
            $topdesigner->designer_image = $imagebaseurl . $topdesigner->designer_image;
            return $topdesigner;
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $topdesigner
        ]);
    }

    // public function designerlistview(Request $request)
    // {
    //     $imagebaseurl = "http://3.7.112.78/bespoke/public/designerimages/";

    //     // Retrieve the user_id from the request if it's passed
    //     $userId = $request->user_id; // This can be null if not passed

    //     // Fetch designers with action = 0 (not deleted)
    //     $designerlistview = Designer::select('id', 'designer_id', 'designer_name', 'designer_image', 'designer_title', 'designer_rating')
    //         ->where('action', '0')
    //         ->get();

    //     // If no designers are found, return a message
    //     if ($designerlistview->isEmpty()) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'No Designer List Found',
    //             'data' => []
    //         ]);
    //     }

    //     // Add base URL to designer images
    //     $designerlistview = $designerlistview->map(function ($designer) use ($imagebaseurl, $userId) {
    //         // Add the full URL for the designer image
    //         $designer->designer_image = $imagebaseurl . $designer->designer_image;

    //         // If user_id is provided, check if the designer is in the wishlist
    //         if ($userId) {
    //             $designer->wishlist = DesignerWishlist::where('user_id', $userId)
    //                 ->where('designer_id', $designer->designer_id)
    //                 ->exists();  // Returns true or false
    //         } else {
    //             $designer->wishlist = false; // If no user_id is passed, set wishlist as false
    //         }

    //         return $designer;
    //     });

    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Data retrieved successfully.',
    //         'data' => $designerlistview
    //     ]);
    // }


    public function designerlistview(Request $request)
    {
        // Check if user_id is provided and valid
        $user_id = null;
        if ($request->has("user_id")) {
            $user = UserLogin::where("action", '0')->where('id', $request->user_id)->first();

            if (!$user) {
                return response()->json([
                    'status' => 'false',
                    'message' => 'No User found.',
                    'data' => []
                ]);
            }

            $user_id = $request->user_id; // Store user_id for later wishlist check
        }

        // Fetch designers
        $shoplist = VendorLogin::select('id', 'shop_name', 'img_path', 'is_customization', 'title', 'rating','description')
            ->where('action', '0')
            ->where('vendor_type', '2')
            ->where('approval_status', '1')
            ->get();

        // Check if any designers exist
        if ($shoplist->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Shop List found.',
                'data' => []
            ]);
        }

        // Base URL for images
        $baseImageUrl = "http://3.7.112.78/bespoke/public/";

        // Fetch lowest offer price and check wishlist for each vendor
        $shoplist->transform(function ($shop) use ($user_id, $baseImageUrl) {
            // Prepend base URL to the image path
            $shop->img_path = $baseImageUrl . $shop->img_path;

            $lowestProduct = Product::where('vendor_id', $shop->id)
                ->orderBy('offer_price', 'asc')
                ->select('actual_price', 'offer_price') // Fetch actual_price and offer_price
                ->first();

            if ($lowestProduct) {
                $shop->lowest_offer_price = $lowestProduct->offer_price;
                $shop->actual_price = $lowestProduct->actual_price;

                // Calculate discount percentage
                $shop->discount_percentage = $lowestProduct->actual_price > 0
                    ? round((($lowestProduct->actual_price - $lowestProduct->offer_price) / $lowestProduct->actual_price) * 100)
                    : 0;
            } else {
                $shop->lowest_offer_price = null;
                $shop->actual_price = null;
                $shop->discount_percentage = null;
            }

            // Check if the shop is in the user's wishlist
            if ($user_id) {
                $isWishlisted = DesignerWishlist::where('user_id', $user_id)
                    ->where('designer_id', $shop->id)
                    ->where('action', '0') // Ensure it's active
                    ->exists();

                $shop->wishlist = $isWishlisted; // true if wishlisted, false otherwise
            } else {
                $shop->wishlist = false; // If no user_id provided, default to false
            }
           
            $specialities = DesignerSpecialities::where('vendor_id',  $shop->id)
            ->where('action', '0') // Only active specialities
            ->pluck('speciality_name');
    
         $shop->specialities= $specialities;
            return $shop;
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $shoplist
        ]);
    }

    public function designerProductList(Request $request)
    {
        // Validate designer_id
        if (!$request->has('designer_id')) {
            return response()->json([
                'status' => 'false',
                'message' => 'Designer ID is required.',
                'data' => []
            ]);
        }
    
        $shop_id = $request->designer_id;
        $user_id = $request->user_id ?? null; // Optional user ID
    
        // Check if shop exists
        $shop = VendorLogin::select('id', 'shop_name', 'img_path', 'is_customization', 'title', 'rating', 'description')
            ->where('id', $shop_id)
            ->where('action', '0')
            ->where('vendor_type', '2')
            ->where('approval_status', '1')
            ->first();
    
        if (!$shop) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Shop found.',
                'data' => []
            ]);
        }
    
        // Base URL for images
        $baseImageUrl = "http://3.7.112.78/bespoke/public/";
    
        // Prepend base URL to the shop image path
        $shop->img_path = $shop->img_path ? $baseImageUrl . $shop->img_path : null;
    
        // Fetch products of the designer shop with join to get category and subcategory names
        $products = Product::select(
            'products.id',
            'products.product_name',
            'products.actual_price',
            'products.offer_price',
            'products.main_image',
            'categories.name as category_name',
            'subcategories.name as subcategory_name',
            'rating'
        )
            ->join('categories', 'products.category', '=', 'categories.id')  // Join with categories
            ->join('subcategories', 'products.subcategory', '=', 'subcategories.id')  // Join with subcategories
            ->where('products.vendor_id', $shop_id)
            ->where('products.action', '0') // Ensure the product is active
            ->get();
    
        // Add "bestseller" attribute based on sale orders
        $products->transform(function ($product) {
            $product->bestseller = SaleOrder::where('product_id', $product->id)
                ->where('action', '0')  // Ensure the sale order is active
                ->exists();
            return $product;
        });
    
        // Get specialities
        $specialities = DesignerSpecialities::where('vendor_id', $shop_id)
            ->where('action', '0') // Only active specialities
            ->pluck('speciality_name');
    
        // Fetch designer portfolio
        $portfolio = DesignerPortfolio::where('designer_id', $shop_id)
            ->where('action', '0') // Only active portfolios
            ->get(['img_path', 'title', 'description'])
            ->transform(function ($item) use ($baseImageUrl) {
                $item->img_path = $baseImageUrl . $item->img_path;
                return $item;
            });
    
        // Get user's favorite product IDs & cart product IDs if user_id is provided
        $favoriteProductIds = [];
        $cartProductIds = [];
    
        if ($user_id) {
            // Fetch favorite products
            $favoriteProductIds = UserFavourites::where('user_id', $user_id)
                ->where('action', '0') // Ensure it's active
                ->pluck('product_id')
                ->toArray();
    
            // Fetch products in the user's cart
            $cartProductIds = UserCart::where('user_id', $user_id)
                ->where('action', '0') // Ensure it's active
                ->pluck('product_id')
                ->toArray();
        }
    
        // Process products
        $products->transform(function ($product) use ($baseImageUrl, $favoriteProductIds, $cartProductIds) {
            $product->main_image = $product->main_image ? $baseImageUrl . $product->main_image : null;
    
            // Calculate discount percentage
            $product->discount_percentage = $product->actual_price > 0
                ? round((($product->actual_price - $product->offer_price) / $product->actual_price) * 100)
                : 0;
    
            // Check if the product is in the user's wishlist
            $product->wishlist = in_array($product->id, $favoriteProductIds);
    
            // Check if the product is in the user's cart
            $product->iscarted = in_array($product->id, $cartProductIds);
    
            return $product;
        });
    
        // Check if designer is wishlisted
        $shop->wishlist = $user_id
            ? DesignerWishlist::where('user_id', $user_id)
                ->where('designer_id', $shop->id)
                ->where('action', '0')
                ->exists()
            : false;
    
        $shop->products = $products;
        $shop->specialities = $specialities;
        $shop->portfolio = $portfolio;
    
        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'designer' => $shop,
        ]);
    }
    
    
    public function addDesignerPortfolio(Request $request)
    {
        // Check if the input is a single portfolio object or an array of portfolios
        $data = $request->isJson() ? (array) $request->all() : [$request->all()];

        // If it's a single portfolio object, wrap it into an array for uniform processing
        if (!isset($data[0])) {
            $data = [$data];
        }

        // Validate the structure of the input
        $validator = Validator::make($data, [
            '*' => 'required|array',  // Ensure each item is an array
            '*.designer_id' => 'required|integer',
            '*.img_path' => 'required|string', // Base64 string validation
            '*.title' => 'required|string|max:255',
            '*.description' => 'required|string',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 400);
        }

        // Track whether it's a single or multiple portfolios
        $isMultiple = count($data) > 1;

        // Iterate through the data (single or multiple items) and process each portfolio
        foreach ($data as $portfolio) {
            // Validate and decode the base64 image string
            $imageData = $portfolio['img_path'];

            // Check if the base64 string is valid
            if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                $imageData = substr($imageData, strpos($imageData, ',') + 1);
                $imageData = base64_decode($imageData);
                $imageType = strtolower($type[1]);

                // Generate a unique name for the image
                $imageName = uniqid() . '.' . $imageType;

                // Define the file path where image will be saved (inside public/designerimages)
                $filePath = public_path('designerimages/' . $imageName);

                // Store the image on the server
                file_put_contents($filePath, $imageData);

                // Save the image path to the database
                $designer_portfolio = new DesignerPortfolio();
                $designer_portfolio->designer_id = $portfolio['designer_id'];
                $designer_portfolio->img_path = 'designerimages/' . $imageName; // Store relative path
                $designer_portfolio->title = $portfolio['title'];
                $designer_portfolio->description = $portfolio['description'];
                $designer_portfolio->save();
            } else {
                // If image data is invalid, return a response
                return response()->json([
                    'status' => 'false',
                    'message' => 'Invalid image data',
                ], 400);
            }
        }

        // Return success response with the appropriate message
        return response()->json([
            'status' => 'true',
            'message' => $isMultiple ? 'Designer portfolios added successfully' : 'Designer portfolio added successfully',
        ]);
    }


    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = Designer::where('action', '0')->orderBy('id', 'desc');

        if ($search) {
            $query->where('designer_name', 'LIKE', "%{$search}%")
                  ->orWhere('designer_title', 'LIKE', "%{$search}%");
        }

        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    // 2. Get Vendors (Type 2) for Dropdown
    public function getMetaData()
    {
        $vendors = VendorLogin::where('vendor_type', '2')
            ->select('id', 'username', 'img_path') // Select username as per legacy code
            ->get();

        return response()->json([
            'status' => true,
            'vendors' => $vendors
        ]);
    }

    // 3. Store
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'designer_id' => 'required',
            'designer_name' => 'required',
            'designer_title' => 'required',
            'designer_rating' => 'required|numeric',
            'img_path' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imageName = null;
        if ($request->hasFile('img_path')) {
            // Store in 'designer_images' folder within public disk
            $imageName = $request->file('img_path')->store('designer_images', 'public');
        }

        $designer = Designer::create([
            'designer_id' => $request->designer_id,
            'designer_name' => $request->designer_name,
            'designer_image' => $imageName,
            'designer_title' => $request->designer_title,
            'designer_rating' => $request->designer_rating,
            'action' => '0'
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Designer added successfully.', 
            'designer' => $designer
        ]);
    }

    // 4. Update
    public function update(Request $request, $id)
    {
        $designer = Designer::find($id);
        if (!$designer) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'designer_id' => 'required',
            'designer_name' => 'required',
            'designer_title' => 'required',
            'designer_rating' => 'required|numeric',
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('img_path')) {
            // Delete old image
            if ($designer->designer_image) {
                Storage::delete('public/' . $designer->designer_image);
            }
            $designer->designer_image = $request->file('img_path')->store('designer_images', 'public');
        }

        $designer->designer_id = $request->designer_id;
        $designer->designer_name = $request->designer_name;
        $designer->designer_title = $request->designer_title;
        $designer->designer_rating = $request->designer_rating;
        $designer->save();

        return response()->json([
            'status' => true, 
            'message' => 'Designer updated successfully.', 
            'designer' => $designer
        ]);
    }

    // 5. Destroy
    public function destroy($id)
    {
        $designer = Designer::find($id);
        if (!$designer) return response()->json(['message' => 'Not found'], 404);

        $designer->action = '1'; // Soft delete
        $designer->save();

        return response()->json(['status' => true, 'message' => 'Designer deleted successfully.']);
    }

    
}
