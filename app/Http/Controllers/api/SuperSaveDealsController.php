<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\SuperSaveDeals;
use Illuminate\Http\Request;
use App\Models\UserFavourites;
use App\Models\UserCart;
use App\Models\Product;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\VendorLogin;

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


  // 1. List Deals
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = SuperSaveDeals::where('action', '0')->orderBy('id', 'desc');

        if ($search) {
            $query->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%");
        }

        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    // 2. Get Meta Data (Vendors & Products)
    public function getMetaData()
    {
        // Fetch vendors (id, type, names)
        $vendors = VendorLogin::select('id', 'vendor_type', 'username', 'shop_name')->get();
        
        // Fetch products (id, vendor_id, name)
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
            'name' => 'required',
            'product_id' => 'required|exists:products,id',
            'title' => 'required',
            'price' => 'required',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imageName = null;
        if ($request->hasFile('brand_logo')) {
            $imageName = $request->file('brand_logo')->store('supersaver_images', 'public');
        }

        $deal = SuperSaveDeals::create([
            'type' => $request->type,
            'name' => $request->name,
            'product_id' => $request->product_id,
            'title' => $request->title,
            'price' => $request->price,
            'brand_logo' => $imageName,
            'action' => '0'
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Super Saver Deal added successfully.', 
            'deal' => $deal
        ]);
    }

    // 4. Update
    public function update(Request $request, $id)
    {
        $deal = SuperSaveDeals::find($id);
        if (!$deal) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'name' => 'required',
            'product_id' => 'required',
            'title' => 'required',
            'price' => 'required',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('brand_logo')) {
            if ($deal->brand_logo) {
                Storage::delete('public/' . $deal->brand_logo);
            }
            $deal->brand_logo = $request->file('brand_logo')->store('supersaver_images', 'public');
        }

        $deal->update([
            'type' => $request->type,
            'name' => $request->name,
            'product_id' => $request->product_id,
            'title' => $request->title,
            'price' => $request->price,
            // brand_logo updated above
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
        $deal = SuperSaveDeals::find($id);
        if (!$deal) return response()->json(['message' => 'Not found'], 404);

        $deal->action = '1';
        $deal->save();

        return response()->json(['status' => true, 'message' => 'Deal deleted successfully.']);
    }


}
