<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Spotlight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\VendorLogin;
class SpotlightController extends Controller
{
    public function spotlightview()
    {
        $imagebaseurl = "http://3.7.112.78/bespoke/public/spotlightimages/";
        // Fetch data from the Spotlight table
        $spotlist = Spotlight::select('id', 'shop_id', 'shop_name', 'background_image', 'price', 'title', 'brand_logo')
            ->where('action', '0')
            ->get();

        // Check if any records are found
        if ($spotlist->isEmpty()) {
            // Return a response with status false if no records are found
            return response()->json([
                'status' => 'false',
                'message' => 'No spotlist found.',
                'data' => []
            ]);
        }

        // Add base URL to img_path for each banner
        $spotlist = $spotlist->map(function ($spotlist) use ($imagebaseurl) {
            $spotlist->background_image = $imagebaseurl . $spotlist->background_image;
            return $spotlist;
        });

        $spotlist = $spotlist->map(function ($spotlist) use ($imagebaseurl) {
            $spotlist->brand_logo = $imagebaseurl . $spotlist->brand_logo;
            return $spotlist;
        });

        // Return a response with status true if records are found
        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $spotlist
        ]);
    }

    // 1. List Spotlights
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = Spotlight::where('action', '0')->orderBy('id', 'desc');

        if ($search) {
            $query->where('shop_name', 'LIKE', "%{$search}%")
                  ->orWhere('title', 'LIKE', "%{$search}%");
        }

        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    // 2. Get Vendors for Dropdown
    public function getMetaData()
    {
        // Fetch vendors where vendor_type is '1' (as per your legacy code)
        $vendors = VendorLogin::where('vendor_type', '1')
            ->select('id', 'shop_name')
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
            'shop_id' => 'required',
            'shop_name' => 'required',
            'price' => 'required|numeric',
            'title' => 'required',
            'img_path' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'brand_logo' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Handle Background Image
        $bgPath = null;
        if ($request->hasFile('img_path')) {
            $bgPath = $request->file('img_path')->store('spotlight_images', 'public');
        }

        // Handle Brand Logo
        $logoPath = null;
        if ($request->hasFile('brand_logo')) {
            $logoPath = $request->file('brand_logo')->store('spotlight_logos', 'public');
        }

        $spotlight = Spotlight::create([
            'shop_id' => $request->shop_id,
            'shop_name' => $request->shop_name,
            'price' => $request->price,
            'title' => $request->title,
            'background_image' => $bgPath, // Note: DB column name from your legacy code
            'brand_logo' => $logoPath,
            'action' => '0'
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Spotlight created successfully.', 
            'spotlight' => $spotlight
        ]);
    }

    // 4. Update
    public function update(Request $request, $id)
    {
        $spotlight = Spotlight::find($id);
        if (!$spotlight) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'shop_id' => 'required',
            'shop_name' => 'required',
            'price' => 'required|numeric',
            'title' => 'required',
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Update Background Image
        if ($request->hasFile('img_path')) {
            if ($spotlight->background_image) {
                Storage::delete('public/' . $spotlight->background_image);
            }
            $spotlight->background_image = $request->file('img_path')->store('spotlight_images', 'public');
        }

        // Update Brand Logo
        if ($request->hasFile('brand_logo')) {
            if ($spotlight->brand_logo) {
                Storage::delete('public/' . $spotlight->brand_logo);
            }
            $spotlight->brand_logo = $request->file('brand_logo')->store('spotlight_logos', 'public');
        }

        $spotlight->update([
            'shop_id' => $request->shop_id,
            'shop_name' => $request->shop_name,
            'price' => $request->price,
            'title' => $request->title,
            // Images are updated directly above if present
        ]);

        return response()->json([
            'status' => true, 
            'message' => 'Spotlight updated successfully.', 
            'spotlight' => $spotlight
        ]);
    }

    // 5. Destroy
    public function destroy($id)
    {
        $spotlight = Spotlight::find($id);
        if (!$spotlight) return response()->json(['message' => 'Not found'], 404);

        $spotlight->action = '1';
        $spotlight->save();

        return response()->json(['status' => true, 'message' => 'Spotlight deleted successfully.']);
    }
}
