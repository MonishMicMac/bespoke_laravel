<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\CurrentDeals;
use App\Models\Product;
use App\Models\UserFavourites;
use App\Models\UserCart;

use App\Models\VendorLogin;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;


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



      public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        // Eager load 'product' relationship if defined in model, otherwise we rely on frontend lookup
        $query = CurrentDeals::where('action', '0')->orderBy('id', 'desc');

        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('type', 'LIKE', "%{$search}%");
        }

        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    // 2. Get Meta Data (Vendors & Products)
    public function getMetaData()
    {
        // Fetch all vendors to filter by type (1=Shop, 2=Designer)
        $vendors = VendorLogin::select('id', 'vendor_type', 'username', 'shop_name')->get();
        
        // Fetch products to filter by vendor_id
        $products = Product::select('id', 'vendor_id', 'product_name')->get();

        return response()->json([
            'status' => true,
            'vendors' => $vendors,
            'products' => $products
        ]);
    }

    // 3. Store
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:Designer,Shop',
            'name' => 'required', // Vendor Name (username or shop_name)
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $deal = CurrentDeals::create([
            'type' => $request->type,
            'name' => $request->name,
            'product_id' => $request->product_id,
            'action' => '0'
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Deal added successfully.', 
            'deal' => $deal
        ]);
    }

    // 4. Update
    public function update(Request $request, $id)
    {
        $deal = CurrentDeals::find($id);
        if (!$deal) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:Designer,Shop',
            'name' => 'required',
            'product_id' => 'required|exists:products,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $deal->update([
            'type' => $request->type,
            'name' => $request->name,
            'product_id' => $request->product_id,
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Deal updated successfully.', 
            'deal' => $deal
        ]);
    }

    // 5. Destroy
    public function destroy($id)
    {
        $deal = CurrentDeals::find($id);
        if (!$deal) return response()->json(['message' => 'Not found'], 404);

        $deal->action = '1'; // Soft delete
        $deal->save();

        return response()->json(['status' => true, 'message' => 'Deal deleted successfully.']);
    }

}
