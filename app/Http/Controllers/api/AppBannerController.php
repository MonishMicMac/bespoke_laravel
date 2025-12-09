<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\AppBanner;
use Illuminate\Http\Request;
use App\Models\DesignerWishlist;
use App\Models\UserFavourites;
use App\Models\UserCart;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Product;
use App\Models\VendorLogin;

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


      // 1. List Banners
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $query = AppBanner::where('action', '0')->orderBy('id', 'desc');
        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    // 2. Get Products & Vendors for Dropdown
    public function getMetaData()
    {
        $products = Product::select('id', 'product_name')->get();
        $vendors = VendorLogin::select('id', 'shop_name')->get();

        return response()->json([
            'status' => true,
            'products' => $products,
            'vendors' => $vendors
        ]);
    }

    // 3. Store Banner
    public function store(Request $request)
    {
        // Check limit
        $bannerCount = AppBanner::where('action', '0')->count();
        if ($bannerCount >= 5) {
            return response()->json([
                'message' => 'Limit Reached: You can only upload 5 active banners.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'img_path' => 'required|image|mimes:jpeg,png,jpg,gif|max:5048', // 5MB
            'type' => 'required|string',
            'navigate' => 'required',
            'searchfield_id' => 'required',
            'searchfield_text' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imagePath = null;
        if ($request->hasFile('img_path')) {
            $imagePath = $request->file('img_path')->store('app_banners', 'public');
        }

        $banner = AppBanner::create([
            'img_path' => $imagePath,
            'type' => $request->type,
            'navigate' => $request->navigate,
            'searchfield_id' => $request->searchfield_id,
            'searchfield_text' => $request->searchfield_text,
            'action' => '0',
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Banner created successfully.', 
            'banner' => $banner
        ]);
    }

    // 4. Update Banner
    public function update(Request $request, $id)
    {
        $banner = AppBanner::find($id);
        if (!$banner) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5048',
            'type' => 'required|string',
            'navigate' => 'required',
            'searchfield_id' => 'required',
            'searchfield_text' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('img_path')) {
            // Delete old image if exists
            if ($banner->img_path) {
                Storage::delete('public/' . $banner->img_path);
            }
            $banner->img_path = $request->file('img_path')->store('app_banners', 'public');
        }

        $banner->type = $request->type;
        $banner->navigate = $request->navigate;
        $banner->searchfield_id = $request->searchfield_id;
        $banner->searchfield_text = $request->searchfield_text;
        $banner->save();

        return response()->json([
            'status' => true, 
            'message' => 'Banner updated successfully.', 
            'banner' => $banner
        ]);
    }

    // 5. Destroy (Soft Delete)
    public function destroy($id)
    {
        $banner = AppBanner::find($id);
        if (!$banner) return response()->json(['message' => 'Not found'], 404);

        $banner->action = '1';
        $banner->save();

        return response()->json(['status' => true, 'message' => 'Banner removed successfully.']);
    }

}
