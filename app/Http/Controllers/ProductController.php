<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\VendorLogin;
use App\Models\ProductImages;
use App\Models\ProductAddon;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\ProductInfo;
use App\Models\Material;

use App\Models\ProductSize;
use App\Models\ProductAddonImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;  // Add this line to import the DB facade

use App\Events\MessageSent;
use App\Models\Message;

class ProductController extends Controller
{

    public function store(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|string',
            'product_name' => 'required|string|max:255',
            'category' => 'required',
            'subcategory' => 'required',
            'actual_price' => 'required|numeric',
            'offer_price' => 'nullable|numeric',
            'gender' => 'required|string|max:50',
            'is_customizable' => 'required|boolean',
            'customizable_price' => 'required',
            'description' => 'nullable|string',
            'main_image' => 'nullable|string', // Main image can be base64 or URL
            'images' => 'required|array',
            'images.*.image_url' => 'required|string',
            'addons' => 'required|array',
            'addons.*.name' => 'required|string|max:255',
            'addons.*.amount' => 'required|numeric',

            'product_size.*.size' => 'required|string|max:10', // Validate size for each entry
            'product_size.*.details' => 'required|array', // Ensure details is an array
            'product_size.*.details.*.detailsName' => 'required|string|max:255', // Validate detailsName in each details entry
            'product_size.*.details.*.detailsValue' => 'required|numeric', // Validate detailsValue in each details entry
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Start the database transaction
        DB::beginTransaction();

        try {
            // Check if the vendor exists and is active
            $vendor = VendorLogin::where('id', $request->vendor_id)
                ->where('action', '0')
                ->first();

            if (!$vendor) {
                return response()->json(['message' => 'Vendor not found or is inactive'], 404);
            }

            // Check if the category exists and is active
            $category = Category::where('id', $request->category)
                ->where('action', '0')
                ->first();

            if (!$category) {
                return response()->json(['message' => 'Category not found or is inactive'], 404);
            }

            // Check if the subcategory exists under the category and is active
            $subcategory = Subcategory::where('id', $request->subcategory)
                ->where('category_id', $category->id)
                ->first();

            if (!$subcategory) {
                return response()->json(['message' => 'Subcategory not found or is inactive'], 404);
            }

            // Generate the product_id in the format prod-1001, prod-1002, etc.
            $lastProduct = Product::orderBy('id', 'desc')->first();
            $lastProductId = $lastProduct ? (int) substr($lastProduct->product_id, 5) : 1000; // Get the numeric part after "prod-"

            // Generate the next product ID with the correct format
            $newProductId = 'prod-' . ($lastProductId + 1); // Generate the next product_id in the format prod-1001

            // Handle main image upload
            if (isset($request->main_image)) {
                if (Str::startsWith($request->main_image, 'data:image')) {
                    $mainImageDecoded = base64_decode(explode(',', $request->main_image)[1]);
                    $mainImageFileName = 'product_main_' . time() . '_' . Str::random(10) . '.png';
                    Storage::disk('public')->put('images/' . $mainImageFileName, $mainImageDecoded);
                    $mainImageUrl = Storage::url('images/' . $mainImageFileName);
                } else {
                    $mainImageUrl = $request->main_image;
                }
            } else {
                $mainImageUrl = null;
            }

            // Create the product with main image
            $product = Product::create([
                'product_id' => $newProductId,
                'vendor_id' => $request->vendor_id,
                'product_name' => $request->product_name,
                'main_image' => $mainImageUrl,
                'category' => $category->id,
                'subcategory' => $subcategory->id,
                'actual_price' => $request->actual_price,
                'offer_price' => $request->offer_price,
                'gender' => $request->gender,
                'is_customizable' => $request->is_customizable,
                'customizable_price' => $request->customizable_price,
                'description' => $request->description,
            ]);

            // Add the product images (base64 to file conversion)
            foreach ($request->images as $imageData) {
                if (Str::startsWith($imageData['image_url'], 'data:image')) {
                    $imageDataDecoded = base64_decode(explode(',', $imageData['image_url'])[1]);
                    $fileName = 'product_' . time() . '_' . Str::random(10) . '.png';
                    Storage::disk('public')->put('images/' . $fileName, $imageDataDecoded);
                    $imageUrl = Storage::url('images/' . $fileName);

                    ProductImages::create([
                        'product_id' => $product->id,
                        'image_url' => $imageUrl,
                        'c_date' => now(),
                    ]);
                } else {
                    ProductImages::create([
                        'product_id' => $product->id,
                        'image_url' => $imageData['image_url'],
                        'c_date' => now(),
                    ]);
                }
            }

            // Add the product addons

            // Handle a single addon
            if ($request->has('addons')) {
                foreach ($request->addons as $addonData) { // ✅ Loop through addons array
                    \Log::info('Processing Addon:', $addonData); // Debugging log

                    // Ensure 'name' and 'amount' exist before accessing them
                    if (!isset($addonData['name']) || !isset($addonData['amount'])) {
                        return response()->json(['status' => 'false', 'message' => 'Addon data is incomplete'], 400);
                    }

                    // Create the addon
                    $addon = ProductAddon::create([
                        'product_id' => $product->id,
                        'name' => $addonData['name'],
                        'amount' => $addonData['amount'],
                        'c_date' => now(),
                    ]);

                    // Handle Addon Image
                    if (isset($addonData['addon_images']) && Str::startsWith($addonData['addon_images'], 'data:image')) {
                        $imageDataDecoded = base64_decode(explode(',', $addonData['addon_images'])[1]);
                        $fileName = 'addon_' . time() . '_' . Str::random(10) . '.png';

                        // Save image to storage
                        Storage::disk('public')->put('addon_images/' . $fileName, $imageDataDecoded);

                        // Generate image URL
                        $imageUrl = Storage::url('addon_images/' . $fileName);

                        // Insert the addon image
                        ProductAddonImage::create([
                            'product_id' => $product->id,
                            'addon_id' => $addon->id,
                            'images' => $imageUrl,
                            'c_date' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }





            // Add product sizes
            // foreach ($request->product_size as $sizeData) {
            //     ProductSize::create([
            //         'product_id' => $product->id,
            //         'size' => $sizeData['size'],
            //         'detail_name' => $sizeData['detailsName'],
            //         'details_value' => $sizeData['detailsValue'],
            //         'action' => '0',
            //     ]);
            // }


            foreach ($request->product_size as $sizeData) {
                // Loop through the details of each size and store each detail in a separate row
                foreach ($sizeData['details'] as $detailData) {
                    ProductSize::create([
                        'product_id' => $product->id,
                        'size' => $sizeData['size'],
                        'detail_name' => $detailData['detailsName'], // Store the detail name
                        'details_value' => $detailData['detailsValue'], // Store the detail value
                        'action' => '0',
                    ]);
                }
            }




            if (isset($request->productDetails)) {
                foreach ($request->productDetails as $detailData) {
                    ProductInfo::create([
                        'product_id' => $product->id,
                        'details_name' => $detailData['detail'],
                        'details_value' => $detailData['value'],
                        'action' => '0',  // Assuming the default action is '0'
                    ]);
                }
            }


            foreach ($request->product_material as $materialData) {
                $materialImageUrl = null;

                if (isset($materialData['material_img']) && Str::startsWith($materialData['material_img'], 'data:image')) {
                    $imageDecoded = base64_decode(explode(',', $materialData['material_img'])[1]);
                    $fileName = 'material_' . time() . '_' . Str::random(10) . '.png';
                    Storage::disk('public')->put('materials/' . $fileName, $imageDecoded);
                    $materialImageUrl = Storage::url('materials/' . $fileName);
                } elseif (isset($materialData['material_img'])) {
                    $materialImageUrl = $materialData['material_img'];
                }

                Material::create([
                    'product_id' => $product->id,
                    'material_name' => $materialData['material_name'],
                    'price' => $materialData['material_price'],
                    'img_path' => $materialImageUrl,
                    'action' => '0',
                ]);
            }


            // Commit the transaction since all operations were successful
            DB::commit();
            // Retrieve the newly created product along with all related data
            $productdetail = Product::with([
                'images',
                'addons',
                'productSizes',
                'productInfo',  // ✅ Use productInfo instead of productDetails
                'materials'
            ])->find($product->id);

            // Return a success response with the created product
            return response()->json(['status' => 'true', 'message' => 'Product created successfully', 'product' => $productdetail], 200);
        } catch (\Exception $e) {
            // Rollback the transaction in case of an error
            DB::rollBack();

            // Return an error response
            return response()->json(['status' => 'false', 'message' => 'An error occurred while creating the product.', 'error' => $e->getMessage()], 500);
        }
    }



    public function view(Request $request)
    {
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'nullable|integer',
            'product_id' => 'nullable|integer',
        ]);

        // Return validation errors if they exist
        if ($validator->fails()) {
            return response()->json(['status' => 'false', 'errors' => $validator->errors()], 422);
        }

        // If vendor_id is provided, fetch products for that vendor
        if ($request->has('vendor_id')) {
            $products = Product::where('vendor_id', $request->vendor_id)
                ->with([
                    'category',
                    'subcategory',
                    'images',
                    'addons.addonImages', // Load addon images
                    'productSizes' // Load product sizes
                ])
                ->get();

            if ($products->isEmpty()) {
                return response()->json(['status' => 'false', 'message' => 'No products found for the given vendor']);
            }

            // Concatenate base URL with image paths
            $products->map(function ($product) {
                $product->images->map(function ($image) {
                    $image->image_url = url('/storage/images/' . basename($image->image_url)); // Concatenate the base URL with image path
                    return $image;
                });
                return $product;
            });

            return response()->json(['status' => 'true', 'message' => 'Products retrieved successfully', 'products' => $products], 200);
        }

        // If product_id is provided, fetch details for that product
        if ($request->has('product_id')) {
            $product = Product::where('id', $request->product_id)
                ->with([
                    'category',
                    'subcategory',
                    'images',
                    'addons.addonImages', // Load addon images
                    'productSizes' // Load product sizes
                ])
                ->first();


            if (!$product) {
                return response()->json(['status' => 'false', 'message' => 'Product not found']);
            }

            // Concatenate base URL with image paths
            $product->images->map(function ($image) {
                $image->image_url = url('/storage/images/' . basename($image->image_url)); // Concatenate the base URL with image path
                return $image;
            });

            return response()->json(['status' => 'true', 'message' => 'Product details retrieved successfully', 'product' => $product], 200);
        }

        // If neither vendor_id nor product_id is provided
        return response()->json(['status' => 'false', 'message' => 'Please provide either vendor_id or product_id']);
    }


    public function editProduct(Request $request, $id)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'product_name' => 'nullable|string|max:255',
            'category' => 'nullable|integer',
            'subcategory' => 'nullable|integer',
            'actual_price' => 'nullable|numeric',
            'offer_price' => 'nullable|numeric',
            'gender' => 'nullable|string|max:50',
            'is_customizable' => 'nullable|boolean',
            'description' => 'nullable|string',
            'action' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the product
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        // Prepare the data to update
        $dataToUpdate = [];

        // Conditionally add fields to the update array if they're present in the request
        if ($request->has('product_name')) {
            $dataToUpdate['product_name'] = $request->product_name;
        }

        if ($request->has('category')) {
            $dataToUpdate['category'] = $request->category;
        }

        if ($request->has('gender')) {
            $dataToUpdate['gender'] = $request->gender;
        }

        if ($request->has('subcategory')) {
            $dataToUpdate['subcategory'] = $request->subcategory;
        }

        if ($request->has('actual_price')) {
            $dataToUpdate['actual_price'] = $request->actual_price;
        }

        if ($request->has('offer_price')) {
            $dataToUpdate['offer_price'] = $request->offer_price;
        }

        if ($request->has('gender')) {
            $dataToUpdate['gender'] = $request->gender;
        }

        if ($request->has('is_customizable')) {
            $dataToUpdate['is_customizable'] = $request->is_customizable;
        }

        if ($request->has('description')) {
            $dataToUpdate['description'] = $request->description;
        }

        if ($request->has('action')) {
            $dataToUpdate['action'] = $request->action;
        }
        // Update the product with only the fields that were provided in the request
        $product->update($dataToUpdate);

        return response()->json(['message' => 'Product updated successfully', 'product' => $product], 200);
    }

    public function editProductImage(Request $request, $id)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [

            'image_url' => 'required|string',  // Base64 string or regular URL validation
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the image by its ID
        $image = ProductImages::find($id);

        if (!$image) {
            return response()->json(['message' => 'Image not found'], 404);
        }

        // Optionally delete old image file if it exists in storage
        if (Storage::disk('public')->exists(str_replace('/storage', '', $image->image_url))) {
            Storage::disk('public')->delete(str_replace('/storage', '', $image->image_url));
        }

        // Check if the image URL is base64 encoded
        if (Str::startsWith($request->image_url, 'data:image')) {
            // Decode base64 image
            $imageDataDecoded = base64_decode(explode(',', $request->image_url)[1]);
            $fileName = 'product_' . time() . '_' . Str::random(10) . '.png';
            Storage::disk('public')->put('images/' . $fileName, $imageDataDecoded);
            $imageUrl = Storage::url('images/' . $fileName);  // Get the image URL after storing it
        } else {
            // If it's not base64 encoded, use the provided URL directly (optional handling)
            $imageUrl = $request->image_url;
        }

        // Update the image record with the new image URL
        $image->update([
            'image_url' => $imageUrl,
            'c_date' => now(),  // Update the creation date or timestamp
        ]);

        return response()->json(['message' => 'Product image updated successfully', 'image_url' => $imageUrl], 200);
    }





    public function editAddons(Request $request, $id)
    {

        // Validate the request
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'amount' => 'nullale|string',
            'action' => 'nullale|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the product
        $addProduct = ProductAddon::find($id);

        if (!$addProduct) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $dataToUpdate = [];


        if ($request->has('name')) {
            $dataToUpdate['name'] = $request->name;
        }

        if ($request->has('amount')) {
            $dataToUpdate['amount'] = $request->amount;
        }

        if ($request->has('action')) {
            $dataToUpdate['action'] = $request->action;
        }


        $addProduct->update($dataToUpdate);


        return response()->json(['message' => 'Product addons updated successfully'], 200);
    }

    public function editAddonImages(Request $request, $addon_id)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'addon_images' => 'required|array',
            'addon_images.*.id' => 'required|integer', // ID of the image to be updated
            'addon_images.*.new_image_url' => 'required|string', // The new image URL or base64 string
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find the addon
        $addon = ProductAddon::find($addon_id);

        if (!$addon) {
            return response()->json(['message' => 'Addon not found'], 404);
        }

        // Loop through the addon_images array and update each image
        foreach ($request->addon_images as $imageData) {
            // Find the image by its ID
            $image = ProductAddonImage::find($imageData['id']);

            if ($image && $image->addon_id == $addon_id) { // Ensure the image belongs to the correct addon
                if (Str::startsWith($imageData['new_image_url'], 'data:image')) {
                    // Handle base64-encoded image
                    $imageDataDecoded = base64_decode(explode(',', $imageData['new_image_url'])[1]);
                    $fileName = 'addon_' . time() . '_' . Str::random(10) . '.png';
                    Storage::disk('public')->put('images/' . $fileName, $imageDataDecoded);
                    $imageUrl = Storage::url('images/' . $fileName);
                } else {
                    // Handle plain URL
                    $imageUrl = $imageData['new_image_url'];
                }


                // Update the image record with the new URL
                $updateSuccess = $image->update([
                    'images' => $imageUrl,
                    'c_date' => now(),
                ]);

                if (!$updateSuccess) {
                    return response()->json(['message' => 'Failed to update image URL'], 500);
                }
            } else {
                return response()->json(['message' => 'Image ID not found or does not belong to this addon'], 404);
            }
        }

        return response()->json(['message' => 'Addon images updated successfully'], 200);
    }





    public function editProductSize(Request $request, $id)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'size' => 'nullable|string|max:255',
            'detail_name' => 'nullable|string|max:255',
            'details_value' => 'nullable|string',
            'action' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $productSize = ProductSize::find($id);

        if (!$productSize) {
            return response()->json(['message' => 'Product size not found'], 404);
        }

        $dataToUpdate = [];

        if ($request->has('size')) {
            $dataToUpdate['size'] = $request->size;
        }

        if ($request->has('detail_name')) {
            $dataToUpdate['detail_name'] = $request->detail_name;
        }

        if ($request->has('details_value')) {
            $dataToUpdate['details_value'] = $request->details_value;
        }

        if ($request->has('action')) {
            $dataToUpdate['action'] = $request->action;
        }

        $productSize->update($dataToUpdate);

        return response()->json(['message' => 'Product size updated successfully'], 200);
    }


    public function getProductSizes($productId)
    {
        // Fetch sizes for the given product_id
        $sizes = ProductSize::where('product_id', $productId)->get();

        if ($sizes->isEmpty()) {
            return response()->json(['message' => 'No sizes found for this product'], 200);
        }

        return response()->json(['sizes' => $sizes], 200);
    }



    public function productView()
    {
        $vendor = VendorLogin::where('action', '0')->where('approval_status', '1')->get();
        $category = Category::where('action', '0')->get();
        return view('product.index', compact('vendor', 'category'));
    }


    public function productViewFilter(Request $request)
    {
        $query = Product::with(['images', 'addons', 'category', 'subcategory', 'productSizes'])
            ->where('action', '0') // Ensure the product itself has action = 0
            ->where('vendor_id', $request->vendor) // Filter by vendor ID
            ->whereHas('vendor', function ($query) {
                $query->where('action', '0')->where('approval_status', '1'); // Filter vendors with action = 0
            });

        // Filter by category if it's selected
        if ($request->category) {
            $query->where('category', $request->category);
        }

        // Filter by subcategory if it's selected
        if ($request->subcategory) {
            $query->where('subcategory', $request->subcategory);
        }

        // Filter by date range if it's provided using LIKE
        if ($request->from_date && $request->expire_date) {
            // Assuming 'from_date' and 'expire_date' are in 'YYYY-MM-DD' format
            $from_date = '%' . $request->from_date . '%';  // Add % for LIKE wildcard (e.g., '2025-01-01%')
            $expire_date = '%' . $request->expire_date . '%';  // Add % for LIKE wildcard (e.g., '2025-01-31%')

            $query->where('created_at', 'LIKE', $from_date)
                ->where('created_at', 'LIKE', $expire_date);
        }

        // Dump the raw SQL query for debugging

        // Execute the query and get the filtered products
        $products = $query->get();

        // Get subcategories for the selected category
        $subcategories = [];
        if ($request->category) {
            $subcategories = Subcategory::where('category_id', $request->category)->get();
        }

        if ($request->ajax()) {
            // If the request is via AJAX, return the filtered products as JSON
            return response()->json([
                'products' => $products
            ]);
        }

        // For regular request, just return the view
        return view('product.index', compact('products', 'subcategories'));
    }


    public function getProductDetails($id)
    {
        $product = Product::with([
            'category',                  // Load category details
            'subcategory',               // Load subcategory details
            'images',                    // Load product images
            'addons.addonImages',        // Load product addons and their images
            'productSizes',              // Load product sizes
            'vendor',                    // Load vendor details
            'productInfo',
            'materials'               // Load product info
        ])
            ->where('action', '0') // Ensure the product's own action is 0
            ->whereHas('vendor', function ($query) {
                $query->where('action', '0'); // Ensure vendor's action is 0
            })
            ->find($id);

        // dd($product);
        // Check if the product exists
        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Return the product details as JSON
        return response()->json([
            'product' => $product
        ]);
    }


    public function deleteProduct($id)
    {
        // Find the product by ID
        $product = Product::find($id);


        // Check if the product exists
        if ($product) {
            // Update the 'action' field to '1'
            $product->update([
                'action' => '1'
            ]);

            // Return a JSON response indicating success
            return response()->json([
                'success' => true,
                'message' => 'Product updated successfully',
                'product' => $product
            ]);
        } else {
            // Return a JSON response indicating failure
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        }
    }


    public function getProductsDetails(Request $request)
    {
        // Validate user_id if it is present in the request
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer|exists:user_login,id', // Make user_id optional if it's not always passed
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Build the query to fetch product details
        $query = Product::with([
            'category:id,name',
            'subcategory:id,name',
            'images:id,product_id,image_url',
            'addons:id,product_id,name,amount',
            'addons.addonImages:id,addon_id,images',
            'productSizes:id,product_id,size,detail_name,details_value',
            'vendor:id',
            'productInfo:id,product_id,details_name,details_value',
            'materials:id,product_id,material_name,price,img_path' // Include product materials
        ])
            ->where('action', '0') // Filter products with action = 0
            ->whereHas('vendor', function ($query) {
                $query->where('action', '0')->where('approval_status', '1'); // Filter vendors with action = 0
            });

        // Additional filters based on request
        if ($request->has('category_id')) {
            $query->where('category', $request->category_id);
        }
        if ($request->has('subcategory_id')) {
            $query->where('subcategory', $request->subcategory_id);
        }
        if ($request->has('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }
        if ($request->has('product_id')) {
            $query->where('id', $request->product_id);
        }
        if ($request->has('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->has('filter')) {
            if ($request->filter == 'low') {
                $query->orderBy('offer_price', 'asc'); // Sort products in ascending order by price
            } elseif ($request->filter == 'high') {
                $query->orderBy('offer_price', 'desc'); // Sort products in descending order by price
            } elseif ($request->filter == 'new') {
                $query->orderBy('created_at', 'desc');
            }
        }


        // Get the products
        $products = $query->get();

        if ($products->isEmpty()) {
            return response()->json(['status' => 'false', 'error' => 'no data']);
        }

        // Base URL for images
        $baseUrl = 'http://3.7.112.78/bespoke/public';

        // Process product images, addon images, and material images
        $products->each(function ($product) use ($baseUrl) {
            if (!empty($product->main_image)) {
                $product->main_image = $baseUrl . $product->main_image;
            }

            $product->images->each(function ($image) use ($baseUrl) {
                $image->image_url = $baseUrl . $image->image_url;
            });

            $product->addons->each(function ($addon) use ($baseUrl) {
                $addon->addonImages->each(function ($addonImage) use ($baseUrl) {
                    if (!empty($addonImage->images)) {
                        $addonImage->image_url = $baseUrl . $addonImage->images;
                    }
                });
            });

            // Group product sizes by unique size and add details
            $groupedSizes = $product->productSizes->groupBy('size')->map(function ($sizes) {
                return [
                    'size' => $sizes->first()->size,
                    'details' => $sizes->map(function ($size) {
                        return [
                            'detail_name' => $size->detail_name,
                            'details_value' => $size->details_value,
                        ];
                    })->values(),
                ];
            })->values();

            // Assign the formatted sizes and remove the original productSizes
            $product->formatted_productsize = $groupedSizes;
            unset($product->productSizes);


            // Process material images
            $product->materials->each(function ($material) use ($baseUrl) {
                if (!empty($material->img_path)) {
                    $material->img_path = $baseUrl . $material->img_path;
                }
            });
        });

        // Return the product details along with materials
        return response()->json([
            'status' => 'true',
            'message' => 'data fetched successfully',
            'data' => $products
        ]);
    }


    public function sendMessage(Request $request)
    {
        $message = new Message();
        $message->content = $request->input('content');
        $message->sender_id = $request->input('sender_id');
        $message->receiver_id = $request->input('receiver_id');
        $message->sender_role = $request->input('sender_role'); // 'user' or 'vendor'
        $message->save();

        // Fire the broadcast event
        event(new MessageSent($message));

        return response()->json(['status' => 'Message Sent!', 'message' => $message]);
    }


    public function getMessages()
    {
        $messages = Message::all();
        return response()->json($messages);
    }

    public function getReceivedMessages(Request $request)
    {
        $receiverId = $request->input('receiver_id');
        $messages = Message::where('receiver_id', $receiverId)->get();

        return response()->json($messages);
    }

    public function getChatMessages(Request $request)
    {
        $senderId = $request->input('sender_id');
        $receiverId = $request->input('receiver_id');

        $messages = Message::where(function ($query) use ($senderId, $receiverId) {
            $query->where('sender_id', $senderId)
                ->where('receiver_id', $receiverId);
        })->orWhere(function ($query) use ($senderId, $receiverId) {
            $query->where('sender_id', $receiverId)
                ->where('receiver_id', $senderId);
        })
            ->orderBy('created_at', 'asc') // Ensure messages are sorted by time
            ->select('sender_id', 'receiver_id', 'content', 'sender_role', 'created_at') // Select only the desired columns
            ->get();

        return response()->json($messages);
    }
    public function productonoff(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,product_id',
            'available_status' => 'required|in:0,1' // Ensure it's either 0 or 1
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Get input values
        $product_id = $request->product_id;
        $available_status = $request->available_status;

        // Find the product by ID
        $product = Product::where('product_id', $product_id)->first();

        if (!$product) {
            return response()->json(['error' => 'Product not found.'], 404);
        }

        // Update the product action based on available_status
        $product->update(['action' => $available_status]);

        return response()->json([
            'status' => 'true',
            'message' => 'Product availability updated successfully.',
            'product_id' => $product_id,
            'new_action' => $available_status
        ]);
    }

    public function productcatelogue(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required',
            'status' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $vendor_id = $request->vendor_id;
        $status = $request->status;

        // Base URL for images
        $baseUrl = "http://3.7.112.78/bespoke/public/";

        // Fetch required columns with filtering on vendor_id and action (status)
        $products = Product::where('vendor_id', $vendor_id)
            ->where('action', $status)
            ->select('id', 'product_id', 'product_name', 'main_image', 'action')
            ->get()
            ->map(function ($product) use ($baseUrl) {
                $product->main_image = $baseUrl . $product->main_image; // Prepend base URL to main_image
                return $product;
            });

        if ($products->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No products found for this vendor with the given status.',
            ], 404);
        }

        return response()->json([
            'status' => 'true',
            'message' => 'Product data fetched successfully.',
            'products' => $products,
        ]);
    }
}
