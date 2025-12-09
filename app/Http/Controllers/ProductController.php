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
use App\Models\Measurement;
use App\Models\ProductSizeNumber;
use App\Models\CartAddon;
use App\Models\UserFavourites;

use App\Models\UserCart;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use App\Models\ProductSize;
use App\Models\ProductAddonImage;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;  // Add this line to import the DB facade

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\MasterMaterial;
use App\Models\MeasurementReference;
use App\Models\ProductMaterial;
use App\Models\ProductPrice;
use Illuminate\Validation\Rule;
use Illuminate\Database\Eloquent\ModelNotFoundException; // <-- ADD THIS

class ProductController extends Controller
{

public function store(Request $request)
{
    // ---------------- 1. VALIDATION ----------------
    $validator = Validator::make($request->all(), [

        // Basic product fields
        'vendor_id' => [
            'required',
            Rule::exists('vendor_login', 'id')->where('action', '0')
        ],
        'product_name' => 'required|string|max:255',

        'category' => [
            'required',
            Rule::exists('categories', 'id')->where('action', '0')
        ],

        'subcategory' => 'required|exists:subcategories,id',
        'gender' => 'required|string|in:Male,Female,Other,Unisex',

        'description' => 'nullable|string',
        'main_image' => 'required|string',

        'is_customizable' => 'required|boolean',
        'is_alter' => 'required|boolean',
        'alter_charge' => 'nullable|numeric|min:0|required_if:is_alter,true',

        // MEASUREMENT REFERENCES
        'measurement_references' => 'required|array|min:1',
        'measurement_references.*.measurement_id' =>
            'required|integer|distinct|exists:measurements,id',
        'measurement_references.*.image' => 'required|string|min:5',

        // Product images
        'images' => 'required|array|min:1',
        'images.*.image_url' => 'required|string',

        // Addons
        'addons' => 'nullable|array',
        'addons.*.name' => 'required_with:addons|string|max:255',
        'addons.*.amount' => 'required_with:addons|numeric|min:0',
        'addons.*.addon_images' => 'nullable|array',
        'addons.*.addon_images.*' => 'nullable|string',

        // MATERIALS (Updated for Meter Price)
        'materials' => 'required|array|min:1',
        'materials.*.material_name' => 'required|string|max:255',
        'materials.*.material_img' => 'required|string',
        
        // Conditional validation for meter price
        'materials.*.one_meter_price' => [
            'nullable',
            'numeric',
            'min:0',
            function ($attribute, $value, $fail) use ($request) {
                // If customizable is true, price is required
                if (filter_var($request->is_customizable, FILTER_VALIDATE_BOOLEAN) && ($value === null || $value === '')) {
                    $fail('The one meter price is required when product is customizable.');
                }
            },
        ],

        // PRICES (Updated for Qty)
        'prices' => 'required|array|min:1',
        'prices.*.material_index' => 'required|integer|min:0',
        'prices.*.size' => 'required|string|max:50',
        'prices.*.actual_price' => 'required|numeric|min:0',
        'prices.*.discount_price' => 'nullable|numeric|min:0',
        'prices.*.qty' => 'required|integer|min:0', // ✅ Added QTY validation

        // PRODUCT SIZE
        'product_size' => 'required|array|min:1',
        'product_size.*.size' => 'required|string|max:50',

        'product_size.*.details' => 'required|array|min:1',
        'product_size.*.details.*.measurement_id' =>
            'required|integer|exists:measurements,id',

        'product_size.*.details.*.detailsValue' =>
            'required|numeric|min:0',

        // PRODUCT SIZE NUMBER
        'product_size_number' => 'required|array|min:1',
        'product_size_number.*.size' => 'required|string|max:50',
        'product_size_number.*.value' => 'required|numeric|min:1',

        // PRODUCT INFO
        'productDetails' => 'nullable|array',
        'productDetails.*.detail' => 'required_with:productDetails|string',
        'productDetails.*.value' => 'required_with:productDetails|string'
    ]);

    // ---------------- 2. CUSTOM LOGIC CHECKS ----------------
    $validator->after(function ($validator) use ($request) {

        if ($validator->errors()->any()) return;

        // Check subcategory belongs to category
        $subcategory = Subcategory::find($request->subcategory);

        if ($subcategory && $subcategory->category_id != $request->category) {
            $validator->errors()->add(
                'subcategory',
                'This subcategory does not belong to the selected category.'
            );
        }

        // Validate material_index in prices
        $materialCount = count($request->materials);

        foreach ($request->prices as $i => $p) {
            if ($p['material_index'] >= $materialCount) {
                $validator->errors()->add(
                    "prices.$i.material_index",
                    "Invalid material_index. Must be less than $materialCount."
                );
            }
        }

        // Ensure every material has at least one price definition
        $materialIndexes = array_keys($request->materials);
        $priceMaterialIndexes = collect($request->prices)
            ->pluck('material_index')
            ->unique()
            ->values()
            ->toArray();

        $missing = array_diff($materialIndexes, $priceMaterialIndexes);

        if (!empty($missing)) {
            foreach ($missing as $mi) {
                $materialName = $request->materials[$mi]['material_name'] ?? "Material";
                $validator->errors()->add(
                    "prices",
                    "$materialName needs at least one price configuration."
                );
            }
        }

        // MEASUREMENT CONSISTENCY CHECK
        $masterMeasurements = collect($request->measurement_references)
            ->pluck('measurement_id')
            ->sort()
            ->values()
            ->toArray();

        foreach ($request->product_size as $i => $sizeData) {
            $sizeMeasurements = collect($sizeData['details'])
                ->pluck('measurement_id')
                ->sort()
                ->values()
                ->toArray();

            if ($masterMeasurements !== $sizeMeasurements) {
                $validator->errors()->add(
                    "product_size.$i.details",
                    "Each size must contain EXACT measurement IDs: " . implode(',', $masterMeasurements)
                );
            }
        }
    });

    // VALIDATION FAIL RESPONSE
    if ($validator->fails()) {
        // Assuming $this->formatErrorsForUser is a helper you have defined
        // If not, simply use $validator->errors()
        $errors = method_exists($this, 'formatErrorsForUser') 
            ? $this->formatErrorsForUser($validator, $request) 
            : $validator->errors();

        return response()->json([
            'status' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ], 200);
    }

    // ---------------- 3. STORE LOGIC ----------------
    DB::beginTransaction();

    try {

        // Helper closure to process base64 images
        $processImage = function ($data, $path, $prefix) {
            if (Str::startsWith($data, 'data:image')) {
                @list($t, $d) = explode(';', $data);
                @list(, $d) = explode(',', $d);
                $decoded = base64_decode($d);
                if ($decoded === false) return null;

                $filename = $prefix . time() . '_' . Str::random(10) . '.png';
                Storage::disk('public')->put("$path/$filename", $decoded);
                return Storage::url("$path/$filename");
            }
            return $data;
        };

        // GENERATE PRODUCT ID
        $last = Product::orderBy('id', 'desc')->first();
        $lastId = $last ? (int) substr($last->product_id, 5) : 1000;
        $newId = 'prod-' . ($lastId + 1);

        // CREATE PRODUCT
        $product = Product::create([
            'product_id' => $newId,
            'vendor_id' => $request->vendor_id,
            'product_name' => $request->product_name,
            'main_image' => $processImage($request->main_image, 'images', 'product_main_'),
            'category' => $request->category,
            'subcategory' => $request->subcategory,
            'gender' => $request->gender,
            'description' => $request->description,

            'is_customizable' => $request->is_customizable,
            'is_alter' => $request->is_alter,
            'alter_charge' => $request->is_alter ? $request->alter_charge : null
        ]);

        // SAVE IMAGES
        foreach ($request->images as $img) {
            ProductImages::create([
                'product_id' => $product->id,
                'image_url' => $processImage($img['image_url'], 'images', 'product_'),
                'c_date' => now()
            ]);
        }

        // SAVE MATERIALS (With one_meter_price)
        $materialMap = []; // Maps array index to database ID
        $isCustomizable = filter_var($request->is_customizable, FILTER_VALIDATE_BOOLEAN);

        foreach ($request->materials as $i => $mat) {

            // Create Master Material if it doesn't exist
            $master = MasterMaterial::firstOrCreate(
                ['material_name' => $mat['material_name']]
            );

            $pm = ProductMaterial::create([
                'product_id' => $product->id,
                'master_material_id' => $master->id,
                'img_path' => $processImage($mat['material_img'], 'materials', 'material_'),
                // ✅ Save Meter Price only if customizable
                'one_meter_price' => $isCustomizable ? ($mat['one_meter_price'] ?? null) : null
            ]);

            $materialMap[$i] = $pm->id;
        }

        // SAVE PRICES (With Qty)
        foreach ($request->prices as $p) {
            ProductPrice::create([
                'product_id' => $product->id,
                'material_id' => $materialMap[$p['material_index']], // Use mapped ID
                'size' => $p['size'],
                'actual_price' => $p['actual_price'],
                'discount_price' => $p['discount_price'] ?? null,
                // ✅ Save Quantity
                'qty' => $p['qty']
            ]);
        }

        // SAVE MEASUREMENT REFERENCES
        foreach ($request->measurement_references as $ref) {
            MeasurementReference::create([
                'product_id' => $product->id,
                'measurement_id' => $ref['measurement_id'],
                'image_url' => $processImage($ref['image'], 'measurements', 'ref_')
            ]);
        }

        // SAVE PRODUCT SIZES (Measurements)
        foreach ($request->product_size as $sizeData) {
            $sizeName = $sizeData['size'];

            foreach ($sizeData['details'] as $d) {
                ProductSize::create([
                    'product_id'     => $product->id,
                    'size'           => $sizeName,
                    'measurement_id' => $d['measurement_id'],
                    'details_value'  => $d['detailsValue'],
                    'action'         => '0'
                ]);
            }
        }

        // SAVE PRODUCT SIZE NUMBERS
        foreach ($request->product_size_number as $sn) {
            ProductSizeNumber::create([
                'product_id' => $product->id,
                'size'       => $sn['size'],
                'value'      => $sn['value']
            ]);
        }

        // SAVE PRODUCT DETAILS
        if ($request->productDetails) {
            foreach ($request->productDetails as $info) {
                ProductInfo::create([
                    'product_id' => $product->id,
                    'details_name' => $info['detail'],
                    'details_value' => $info['value'],
                    'action' => '0'
                ]);
            }
        }

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Product created successfully',
            'product_id' => $product->id
        ], 200);

    } catch (\Exception $e) {

        DB::rollBack();

        Log::channel('product_errors')->error("EXCEPTION DURING PRODUCT CREATION", [
            'timestamp' => now()->toDateTimeString(),
            'error_message' => $e->getMessage(),
            'error_line' => $e->getLine(),
            'file' => $e->getFile(),
            'vendor_id' => $request->vendor_id,
            'product_name' => $request->product_name
        ]);

        return response()->json([
            'status' => false,
            'message' => 'An error occurred while creating the product.',
            'error' => $e->getMessage()
            // 'line' => $e->getLine() // Uncomment for debugging
        ], 500); // Changed to 500 for server error
    }
}



/**********************************************
 * HUMAN-FRIENDLY ERROR FORMATTER
 **********************************************/
private function formatErrorsForUser($validator, $request)
{
    $formatted = [];

    foreach ($validator->errors()->messages() as $field => $messages) {

        foreach ($messages as $msg) {

            $label = $field; // default fallback
            $inputValue = data_get($request->all(), $field); // Get exact input value

            // ---------------- SIZE LABEL ----------------
            if (preg_match('/product_size\.(\d+)\.size/', $field, $m)) {
                $index = $m[1];
                $label = "Size " . ($request->product_size[$index]['size'] ?? "Unknown");
            }

            // ---------------- SIZE MEASUREMENT DETAILS ----------------
            if (preg_match('/product_size\.(\d+)\.details\.(\d+)\.measurement_id/', $field, $m)) {
                $sizeIndex = $m[1];
                $detailIndex = $m[2];

                $sizeName = $request->product_size[$sizeIndex]['size'];
                $measurementId = $request->product_size[$sizeIndex]['details'][$detailIndex]['measurement_id'];

                $measurementName = Measurement::find($measurementId)->name ?? "Unknown Measurement";

                $label = "$measurementName for size $sizeName";
            }

            // ---------------- MATERIALS ----------------
            if (preg_match('/materials\.(\d+)\.(.*)/', $field, $m)) {
                $index = $m[1];
                $fieldName = $m[2];

                $materialName = $request->materials[$index]['material_name'] ?? "Material";
                $label = "$materialName ($fieldName)";
            }

            // ---------------- PRICES ----------------
            if (preg_match('/prices\.(\d+)\.material_index/', $field, $m)) {
                $priceIndex = $m[1];
                $matIndex = $request->prices[$priceIndex]['material_index'];

                $materialName = $request->materials[$matIndex]['material_name'] ?? "Unknown Material";
                $label = "Price for $materialName";
            }

            // ---------------- MEASUREMENT REFERENCES ----------------
            if (preg_match('/measurement_references\.(\d+)\.measurement_id/', $field, $m)) {
                $index = $m[1];
                $measurementId = $request->measurement_references[$index]['measurement_id'];

                $measurementName = Measurement::find($measurementId)->name ?? "Unknown Measurement";

                $label = "Measurement Reference: $measurementName";
            }

            // ---------------- ADD TO RESPONSE ----------------
            $formatted[] = [
                'field' => $label,
                'message' => $msg
            ];

            // ---------------- LOG ERROR ----------------
            Log::channel('product_errors')->error("PRODUCT VALIDATION FAILED", [
                'timestamp'     => now()->toDateTimeString(),
                'ip'            => request()->ip(),
                'vendor_id'     => $request->vendor_id ?? null,
                'product_name'  => $request->product_name ?? null,
                'field_raw'     => $field,
                'field_label'   => $label,
                'input_value'   => $inputValue,
                'error_message' => $msg,
                'full_request'  => $request->all()
            ]);
        }
    }

    return $formatted;
}









   public function view(Request $request)
{
    $startTime = microtime(true); // measure execution time

    // Log incoming request
    Log::channel('product_view')->info('Incoming Request', [
        'IP' => $request->ip(),
        'data' => $request->all()
    ]);

    // Validate request
    $validator = Validator::make($request->all(), [
        'vendor_id' => 'nullable|integer',
        'product_id' => 'nullable|integer',
    ]);

    if ($validator->fails()) {

        Log::channel('product_view')->warning('Validation Failed', [
            'errors' => $validator->errors(),
        ]);

        return response()->json([
            'status' => 'false',
            'errors' => $validator->errors()
        ], 200);
    }

    // ---------------- VENDOR PRODUCTS ----------------
    if ($request->has('vendor_id')) {

        Log::channel('product_view')->info('Fetching vendor products', [
            'vendor_id' => $request->vendor_id
        ]);

        $products = Product::where('vendor_id', $request->vendor_id)
            ->with([
                'category',
                'subcategory',
                'images',
                'addons.addonImages',
                'productSizes'
            ])
            ->get();

        Log::channel('product_view')->info('Vendor Product Count', [
            'vendor_id' => $request->vendor_id,
            'count' => $products->count()
        ]);

        if ($products->isEmpty()) {

            Log::channel('product_view')->warning('No Products Found', [
                'vendor_id' => $request->vendor_id
            ]);

            return response()->json([
                'status' => 'false',
                'message' => 'No products found for the given vendor'
            ]);
        }

        // Update image URLs
        $products->map(function ($product) {
            $product->images->map(function ($image) {
                $image->image_url = url('/storage/images/' . basename($image->image_url));
                return $image;
            });
            return $product;
        });

        // Log success
        Log::channel('product_view')->info('Vendor products returned successfully', [
            'vendor_id' => $request->vendor_id
        ]);

        return response()->json([
            'status' => 'true',
            'message' => 'Products retrieved successfully',
            'products' => $products
        ], 200);
    }

    // ---------------- SINGLE PRODUCT ----------------
    if ($request->has('product_id')) {

        Log::channel('product_view')->info('Fetching single product', [
            'product_id' => $request->product_id
        ]);

        $product = Product::where('id', $request->product_id)
            ->with([
                'category',
                'subcategory',
                'images',
                'addons.addonImages',
                'productSizes'
            ])
            ->first();

        if (!$product) {

            Log::channel('product_view')->warning('Product Not Found', [
                'product_id' => $request->product_id
            ]);

            return response()->json([
                'status' => 'false',
                'message' => 'Product not found'
            ]);
        }

        // Update image URLs
        $product->images->map(function ($image) {
            $image->image_url = url('/storage/images/' . basename($image->image_url));
            return $image;
        });

        Log::channel('product_view')->info('Single product returned successfully', [
            'product_id' => $request->product_id
        ]);

        return response()->json([
            'status' => 'true',
            'message' => 'Product details retrieved successfully',
            'product' => $product
        ], 200);
    }

    // ---------------- NO INPUT ----------------
    Log::channel('product_view')->warning('Missing filter', [
        'input' => $request->all()
    ]);

    return response()->json([
        'status' => 'false',
        'message' => 'Please provide either vendor_id or product_id'
    ]);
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
            return response()->json(['errors' => $validator->errors()], 200);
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
            return response()->json(['errors' => $validator->errors()], 200);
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
            return response()->json(['errors' => $validator->errors()], 200);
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
            return response()->json(['errors' => $validator->errors()], 200);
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
                    return response()->json(['message' => 'Failed to update image URL'], 200);
                }
            } else {
                return response()->json(['message' => 'Image ID not found or does not belong to this addon'], 404);
            }
        }

        return response()->json(['message' => 'Addon images updated successfully'], 200);
    }





public function editProductSize(Request $request, $id)
{
    // ✅ Step 1: Validate inputs
    $validator = Validator::make($request->all(), [
        'size' => 'sometimes|string|max:255',
        'detail_name' => 'sometimes|string|max:255',
        'details_value' => 'sometimes|numeric', // numeric makes more sense for measurement values
        'action' => 'sometimes|in:0,1', // optional but ensures only valid action values
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'errors' => $validator->errors()
        ], 200);
    }

    // ✅ Step 2: Find the ProductSize record
    $productSize = ProductSize::find($id);
    if (!$productSize) {
        return response()->json([
            'status' => false,
            'message' => 'Product size not found'
        ], 404);
    }

    // ✅ Step 3: Prepare data to update only what’s sent
    $dataToUpdate = $request->only(['size', 'detail_name', 'details_value', 'action']);

    if (empty($dataToUpdate)) {
        return response()->json([
            'status' => false,
            'message' => 'No valid fields provided for update.'
        ], 200);
    }

    // ✅ Step 4: Perform update
    $productSize->update($dataToUpdate);

    return response()->json([
        'status' => true,
        'message' => 'Product size updated successfully',
        'updated_data' => $productSize
    ], 200);
}




  public function getProductSizes($productId)
{
    // Fetch all sizes for the given product_id
    $sizes = ProductSize::where('product_id', $productId)
        ->with('measurement:id,name') // if you have a measurement relationship
        ->get();

    if ($sizes->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'No sizes found for this product',
        ], 200);
    }

    // Group by size and transform structure
    $grouped = $sizes->groupBy('size')->map(function ($items, $size) {
        return [
            'size' => $size,
            'details' => $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'measurement_id' => $item->measurement_id,
                    'detail_name' => $item->measurement->name ?? null,
                    // 'detail_name' => $item->detail_name,
                    'details_value' => $item->details_value,
                    'action' => $item->action,
                ];
            })->values()
        ];
    })->values();

    return response()->json([
        'status' => true,
        'product_id' => $productId,
        'sizes' => $grouped
    ], 200);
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
            ], 200);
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
            ], 200);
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
            ], 200);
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



    public function search(Request $request)
{
    
    $query = $request->input('q');

    if (!$query) {
        return response()->json([
            'message' => 'Please enter a search query',
            'data' => []
        ]);
    }

    // Scout Search (Meilisearch)
    $products = \App\Models\Product::search($query)->get();

  
    return response()->json([
        'count' => $products->count(),
        'data'  => $products
    ]);
}


public function getVendorProducts(Request $request)
{
    $vendorId = $request->vendor_id;
    $perPage = $request->input('per_page', 15);

    $products = Product::query()
        ->where('vendor_id', $vendorId)
        ->select([ 
            'id',
            'vendor_id',
            'product_name',
            'rating',
            'is_customizable'
        ])
        ->with([
            'images:id,product_id,image_url', 
            'vendor:id,shop_name' 
        ])
        ->withMin('prices', 'actual_price') 
        ->withMin('prices', 'discount_price') 
        ->orderBy('id', 'desc')
        ->paginate($perPage)
        // ⭐ ADD THIS LINE
        ->appends($request->query())
        // ⭐ ---
        ->through(function ($product) {
            return [
                'id' => $product->id,
                'product_name' => $product->product_name,
                'vendor_name' => $product->vendor ? $product->vendor->shop_name : null,
                'rating' => $product->rating,
                'is_customizable' => $product->is_customizable,
                'actual_price' => $product->prices_min_actual_price,
                'discount_price' => $product->prices_min_discount_price,
                'images' => $product->images
            ];
        });

    return response()->json([
        'status' => true,
        'data'   => $products
    ]);
}


public function productdetails(Request $request, $product_id)
{
    try {

        // Validate user_id (optional)
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer|exists:user_login,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 200);
        }

        $product = Product::with([
            'vendor:id,shop_name',
            'category:id,name',
            'subcategory:id,name',

            'images:product_id,image_url',

            'productInfo',

            'productSizes:product_id,size,measurement_id,details_value',
            'productSizes.measurement:id,name',

            'measurementReferences:id,product_id,measurement_id,image_url',
            'measurementReferences.measurement:id,name',

            'productMaterials:id,product_id,master_material_id,img_path,one_meter_price',
            'productMaterials.masterMaterial:id,material_name',
            'productMaterials.prices:material_id,size,actual_price,discount_price',

            'addons.images'
        ])
        ->findOrFail($product_id);

        $baseUrl = 'http://3.7.112.78/bespoke/public';

        // ⭐ PROCESS IMAGES
        $product->all_images = collect($product->images)->map(function ($img) use ($baseUrl) {
            return $baseUrl . $img->image_url;
        });

        // ⭐ FAVORITE + CART (Only if user_id is passed)
        $user_id = $request->user_id ?? null;
        $isFavorite = false;
        $isCarted = false;
        $cartDetails = [];

        if ($user_id) {

            // ⭐ FAVORITE CHECK
            $isFavorite = UserFavourites::where('user_id', $user_id)
                ->where('product_id', $product->id)
                ->exists();

            // ⭐ CART CHECK
            $cartItems = UserCart::where('user_id', $user_id)
                ->where('product_id', $product->id)
                ->get();

            if ($cartItems->isNotEmpty()) {
                $isCarted = true;

                $cartDetails = $cartItems->map(function ($cart) {
                    return [
                        'cart_qty' => $cart->cart_qty,
                        'cart_size' => $cart->size,
                        'cart_materialid' => $cart->material_id,
                        'cart_addons' => CartAddon::where('cart_id', $cart->id)
                            ->get()
                            ->map(function ($addon) {
                                return [
                                    'addon_id' => $addon->add_on_id
                                ];
                            })
                    ];
                });
            }
        }

        // ⭐ ADD SPECIAL KEYS
        $product->wishlist = $isFavorite;
        $product->iscarted = $isCarted;
        $product->cart_details = $cartDetails;

        return response()->json([
            'status' => true,
            'message' => 'Product details retrieved successfully',
            'data' => $product
        ], 200);

    } catch (ModelNotFoundException $e) {

        return response()->json([
            'status' => false,
            'message' => 'Product not found.'
        ], 404);

    } catch (\Exception $e) {

        Log::error("Error fetching product details (ID: $product_id): " . $e->getMessage());

        return response()->json([
            'status' => false,
            'message' => 'An error occurred while fetching product details.'
        ], 200);
    }
}


 public function getProductSizeDetails($product_id)
{
    try {
        // Fetch product size numbers
        $sizeNumbers = ProductSizeNumber::where('product_id', $product_id)->get();

        if ($sizeNumbers->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No size data found for this product.'
            ], 404);
        }

        // Fetch product sizes with measurement names
        $measurements = ProductSize::with('measurement:id,name')
            ->where('product_id', $product_id)
            ->get();

        // Group measurement details by size (S => [...], M => [...])
        $measurementGrouped = $measurements->groupBy('size')->map(function ($items) {
            return $items->map(function ($item) {
                return [
                    'measurement_id' => $item->measurement_id,
                    'measurementName' => $item->measurement->name ?? null
                ];
            });
        });

        // Build final response
        $result = [];

        foreach ($sizeNumbers as $sn) {
            $result[] = [
                'size' => $sn->size,
                'value' => $sn->value,
                'measurements' => $measurementGrouped[$sn->size] ?? []
            ];
        }

        return response()->json([
            'status' => true,
            'data' => $result
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'status' => false,
            'message' => 'Error fetching data',
            'error' => $e->getMessage()
        ], 200);
    }
}


public function getProductMeasurementImages($product_id)
{
    try {

        // Load measurement references + measurement name + original measurement image
        $measurementRefs = MeasurementReference::with('measurement:id,name,img_path')
            ->where('product_id', $product_id)
            ->get();

        if ($measurementRefs->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No measurement references found for this product.'
            ], 404);
        }

        // Format response
        $result = $measurementRefs->map(function ($ref) {
            return [
                'measurement_id'   => $ref->measurement_id,
                'measurementName'  => $ref->measurement->name ?? null,
                'reference_image'  => $ref->image_url
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $result
        ], 200);

    } catch (\Exception $e) {

        return response()->json([
            'status' => false,
            'message' => 'Error fetching measurement images',
            'error' => $e->getMessage()
        ], 200);
    }
}


    public function feedProducts(Request $request)
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer|exists:user_login,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'sub_category_id' => 'nullable|integer|exists:subcategories,id',
            'gender' => 'nullable|string',
            'rating' => 'nullable|numeric',
            'size' => 'nullable|string',
            'vendor_id' => 'nullable|integer|exists:vendor_login,id',
            'min_price' => 'nullable|numeric',
            'max_price' => 'nullable|numeric',
            'sort' => 'nullable|string',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'page' => 'nullable|integer',
            'per_page' => 'nullable|integer'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 200);
        }

        $baseUrl = 'http://3.7.112.78/bespoke/public';
        $perPage = $request->per_page ?? 20;

        // ---------------------------------------
        // ⭐ BASE QUERY WITH FILTER CONDITIONS
        // ---------------------------------------
        $productsQuery = Product::with(['images:id,product_id,image_url', 'vendor:id,shop_name'])
            ->withMin('prices', 'actual_price')
            ->withMin('prices', 'discount_price');

        // ⭐ CATEGORY FILTER
        if ($request->category_id) {
            $productsQuery->where('category', $request->category_id);
        }

        // ⭐ SUBCATEGORY FILTER
        if ($request->sub_category_id) {
            $productsQuery->where('subcategory', $request->sub_category_id);
        }

        // GENDER
        if ($request->gender) {
            $productsQuery->where('gender', $request->gender);
        }

        // MIN RATING
        if ($request->rating) {
            $productsQuery->where('rating', '>=', $request->rating);
        }

        // VENDOR
        if ($request->vendor_id) {
            $productsQuery->where('vendor_id', $request->vendor_id);
        }

        // SIZE FILTER (product_prices table)
        if ($request->size) {
            $productsQuery->whereIn('id', function ($q) use ($request) {
                $q->select('product_id')
                    ->from('product_prices')
                    ->where('size', $request->size);
            });
        }

        // PRICE RANGE (using product_prices table)
        if ($request->min_price) {
            $productsQuery->whereIn('id', function ($q) use ($request) {
                $q->select('product_id')
                    ->from('product_prices')
                    ->where('discount_price', '>=', $request->min_price);
            });
        }

        if ($request->max_price) {
            $productsQuery->whereIn('id', function ($q) use ($request) {
                $q->select('product_id')
                    ->from('product_prices')
                    ->where('discount_price', '<=', $request->max_price);
            });
        }
        // ⭐ DATE RANGE FILTER
        if ($request->from_date && $request->to_date) {
            $productsQuery->whereBetween('created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59'
            ]);
        } else {
            if ($request->from_date) {
                $productsQuery->whereDate('created_at', '>=', $request->from_date);
            }

            if ($request->to_date) {
                $productsQuery->whereDate('created_at', '<=', $request->to_date);
            }
        }


        switch ($request->sort) {

            case 'price_low_high':
                $productsQuery->orderBy('prices_min_discount_price', 'asc');
                break;

            case 'price_high_low':
                $productsQuery->orderBy('prices_min_discount_price', 'desc');
                break;

            case 'rating':
                $productsQuery->orderBy('rating', 'desc');
                break;

            case 'latest':
            default:
                $productsQuery->orderBy('id', 'desc');
                break;
        }

        // ⭐ PAGINATION
        $products = $productsQuery->paginate($perPage)
            ->through(function ($product) use ($request, $baseUrl) {

                // ⭐ MAIN IMAGE
                $image = $product->images->first()
                    ? $baseUrl . $product->images->first()->image_url
                    : null;

                // ⭐ FAVORITE
                $isFavorite = false;
                if ($request->user_id) {
                    $isFavorite = UserFavourites::where('user_id', $request->user_id)
                        ->where('product_id', $product->id)
                        ->exists();
                }

                // ⭐ CART DETAILS
                $cartDetails = [];
                $isCarted = false;

                if ($request->user_id) {
                    $cartItems = UserCart::where('user_id', $request->user_id)
                        ->where('product_id', $product->id)
                        ->get();

                    if ($cartItems->isNotEmpty()) {
                        $isCarted = true;

                        $cartDetails = $cartItems->map(function ($cart) {
                            return [
                                'cart_qty' => $cart->cart_qty,
                                'cart_size' => $cart->size,
                                'cart_materialid' => $cart->material_id,
                                'cart_addons' => CartAddon::where('cart_id', $cart->id)
                                    ->get()
                                    ->map(function ($addon) {
                                        return [
                                            'addon_id' => $addon->add_on_id
                                        ];
                                    })
                            ];
                        });
                    }
                }

                // ⭐ DISCOUNT PERCENT
                $discountPercent = null;
                if ($product->prices_min_actual_price && $product->prices_min_discount_price) {
                    $discountPercent = round(
                        (($product->prices_min_actual_price - $product->prices_min_discount_price)
                            / $product->prices_min_actual_price) * 100
                    );
                }

                return [
                    'id'                => $product->id,
                    'product_name'      => $product->product_name,
                    'vendor_name'       => $product->vendor?->shop_name,
                    'rating'            => $product->rating,
                    'actual_price'      => $product->prices_min_actual_price,
                    'discount_price'    => $product->prices_min_discount_price,
                    'discount_percent'  => $discountPercent,
                    'is_customizable'   => $product->is_customizable,
                    'wishlist'          => $isFavorite,
                    'iscarted'          => $isCarted,
                    'cart_details'      => $cartDetails,
                    'image'             => $image
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'Feed products loaded',
            'data' => $products
        ]);
    }



    public function productUpdate(Request $request, $id)
{
    try {

        // ---------------- 1. VALIDATION ----------------
        $validator = Validator::make($request->all(), [
            // Basic Product Fields
            'product_name' => 'sometimes|string|max:255',
            'category' => 'sometimes|integer|exists:categories,id',
            'subcategory' => 'sometimes|integer|exists:subcategories,id',
            'gender' => 'sometimes|string|in:Male,Female,Other,Unisex',
            'description' => 'sometimes|string',

            // Toggles & Charges
            'is_customizable' => 'sometimes|boolean',
            'is_alter' => 'sometimes|boolean',
            'alter_charge' => 'nullable|numeric|min:1', // Will be checked via logic if is_alter becomes true

            // Materials Validation (Matches your JSON structure)
            'materials' => 'sometimes|array',
            'materials.*.material_id' => 'required_with:materials|integer',
            'materials.*.one_meter_price' => 'required_with:materials|numeric|min:1',

            // Prices Validation (Optional, but ready for Qty updates)
            'prices' => 'sometimes|array',
            'prices.*.price_id' => 'required_with:prices|integer|exists:product_prices,id',
            'prices.*.qty' => 'required_with:prices|integer|min:0',
            
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 200);
        }

        // ---------------- 2. FETCH PRODUCT ----------------
        $product = Product::find($id);
        if (!$product) {
            return response()->json(['status' => false, 'message' => 'Product not found'], 404);
        }

        // ---------------- 3. ALTER LOGIC ----------------
        $oldAlter = (int)$product->is_alter;
        // Use filter_var to handle string "1"/"0" from JSON correctly as boolean/int
        $newAlterInput = $request->has('is_alter') ? filter_var($request->is_customizable, FILTER_VALIDATE_BOOLEAN) : $oldAlter;
        $newAlter = $newAlterInput ? 1 : 0;

        // If switching from No Alter (0) to Alter (1), require charge
        if ($oldAlter === 0 && $newAlter === 1) {
            // Check if alter_charge is provided in request OR already exists in DB
            $hasCharge = $request->filled('alter_charge') || ($product->alter_charge > 0);
            
            if (!$hasCharge) {
                return response()->json([
                    'status' => false,
                    'message' => 'alter_charge is required when enabling alter options.'
                ], 200);
            }
        }

        // ---------------- 4. CUSTOMIZABLE LOGIC ----------------
        $oldCustomizable = (int)$product->is_customizable;
        $newCustomizableInput = $request->has('is_customizable') ? filter_var($request->is_customizable, FILTER_VALIDATE_BOOLEAN) : $oldCustomizable;
        $newCustomizable = $newCustomizableInput ? 1 : 0;

        $materialsToUpdate = $request->input('materials', []);
        $resolvedMaterials = [];

        // If switching Customizable 0 -> 1, ensure materials with prices are provided
        if ($oldCustomizable === 0 && $newCustomizable === 1) {
            if (empty($materialsToUpdate)) {
                return response()->json([
                    'status' => false,
                    'message' => 'You must provide materials with one_meter_price when enabling customizable options.'
                ], 200);
            }
        }

        // ---------------- 5. PROCESS MATERIALS (If Provided) ----------------
        if (!empty($materialsToUpdate)) {
            foreach ($materialsToUpdate as $mat) {
                $providedId = $mat['material_id'];
                $oneMeterPrice = $mat['one_meter_price'];

                // Try to match product_material.id OR master_material_id
                // This allows sending either ID in the JSON
                $pm = ProductMaterial::where(function ($query) use ($providedId) {
                        $query->where('id', $providedId)
                              ->orWhere('master_material_id', $providedId);
                    })
                    ->where('product_id', $product->id)
                    ->first();

                if (!$pm) {
                    Log::channel('product_update_errors')->error("Invalid material for product update", [
                        "product_id" => $id,
                        "invalid_material_id" => $providedId
                    ]);

                    return response()->json([
                        'status' => false,
                        'message' => "Material ID {$providedId} does not belong to this product."
                    ], 200);
                }

                $resolvedMaterials[$pm->id] = $oneMeterPrice;
            }
        }

        // ---------------- 6. UPDATE PRODUCT FIELDS ----------------
        // Only update fields present in the request
        $product->update($request->only([
            'product_name',
            'category',
            'subcategory',
            'gender',
            'description',
            'is_customizable',
            'is_alter',
            'alter_charge'
        ]));

        // ---------------- 7. UPDATE MATERIAL PRICES ----------------
        if (!empty($resolvedMaterials)) {
            foreach ($resolvedMaterials as $pmId => $price) {
                ProductMaterial::where('id', $pmId)
                    ->update(['one_meter_price' => $price]);
            }
        }

        // ---------------- 8. UPDATE PRICE QTY (If Provided) ----------------
   // ---------------- 8. UPDATE PRICE QTY (If Provided) ----------------
        if ($request->has('prices')) {
            foreach ($request->prices as $priceData) {
                
                $priceRecord = ProductPrice::where('id', $priceData['price_id'])
                    ->where('product_id', $product->id) // Security check
                    ->first();

                if ($priceRecord) {
                    $newQty = (int)$priceData['qty'];

                    // AUTOMATIC LOGIC: 
                    // If qty is 0, it must be Out of Stock (1). 
                    // If qty > 0, it is Available (0).
                    $outOfStockStatus = ($newQty === 0) ? '1' : '0';

                    $updateData = [
                        'qty' => $newQty,
                        'is_out_stock' => $outOfStockStatus
                    ];
                    
                    $priceRecord->update($updateData);
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Product updated successfully'
        ], 200);

    } catch (\Exception $e) {

        Log::channel('product_update_errors')->error("UPDATE EXCEPTION", [
            "product_id" => $id,
            "message" => $e->getMessage(),
            "line" => $e->getLine(),
            "input" => $request->all()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Something went wrong during update.',
            'error' => $e->getMessage()
        ], 500);
    }
}





public function editMaterial(Request $request)
{
    try {

        $validator = Validator::make($request->all(), [
            "product_material_id" => "required|integer|exists:product_materials,id",
            "master_material_id"  => "sometimes|integer|exists:master_materials,id",
            "one_meter_price"     => "sometimes|numeric|min:1",
            "material_img"        => "sometimes|string",
            "action"              => "sometimes|in:0,1"   // <--- ADD ACTION VALIDATION
        ]);

        if ($validator->fails()) {
            return response()->json([
                "status" => false,
                "errors" => $validator->errors()
            ], 200);
        }

        $pm = ProductMaterial::find($request->product_material_id);
        if (!$pm)
            return response()->json(["status"=>false,"message"=>"Material not found"],404);

        // ----------------------------------------------------
        //  ⭐ If action = 1 → Soft Delete Material
        // ----------------------------------------------------
        if ($request->has("action") && $request->action == '1') {

            $pm->action = '1';
            $pm->save();

            return response()->json([
                "status" => true,
                "message" => "Material deleted successfully"
            ]);
        }

        // ----------------------------------------------------
        //  ⭐ NORMAL UPDATE PROCESS
        // ----------------------------------------------------

        // UPDATE MASTER MATERIAL
        if ($request->has("master_material_id")) {
            $pm->master_material_id = $request->master_material_id;
        }

        // UPDATE PRICE
        if ($request->has("one_meter_price")) {
            $pm->one_meter_price = $request->one_meter_price;
        }

        // UPDATE IMAGE
        if ($request->has("material_img") && Str::startsWith($request->material_img, "data:image")) {

            $decoded = base64_decode(explode(",", $request->material_img)[1]);
            $file = "material_" . time() . "_" . Str::random(10) . ".png";

            Storage::disk("public")->put("materials/" . $file, $decoded);

            $pm->img_path = "/storage/materials/" . $file;
        }

        $pm->save();

        return response()->json([
            "status" => true,
            "message" => "Material updated successfully"
        ]);

    } catch (\Exception $e) {

        Log::channel("update_error")->error("Material Update Error", [
            "error" => $e->getMessage(),
            "line"  => $e->getLine(),
            "input" => $request->all()
        ]);

        return response()->json([
            "status" => false,
            "message" => "Something went wrong",
            "error"   => $e->getMessage()
        ], 200);
    }
}




public function editPrice(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'size' => 'sometimes|string',
        'actual_price' => 'sometimes|numeric',
        'discount_price' => 'nullable|numeric'
    ]);

    if ($validator->fails()) return response()->json(['status'=>false,'errors'=>$validator->errors()],200);

    $price = ProductPrice::find($id);
    if (!$price) return response()->json(['status'=>false,'message'=>'Price not found'],404);

    $price->update($request->only(['size','actual_price','discount_price']));

    return response()->json(['status'=>true,'message'=>'Price updated']);
}
public function editProductSizeNumber(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'size' => 'sometimes|string',
        'value' => 'sometimes|numeric'
    ]);

    if ($validator->fails()) {
        return response()->json(['status'=>false,'errors'=>$validator->errors()],200);
    }


    $sizeNum = ProductSizeNumber::find($id);

  
    if (!$sizeNum) return response()->json(['status'=>false,'message'=>'Not found'],404);

    $sizeNum->update($request->only(['size','value']));

    return response()->json(['status'=>true,'message'=>'Size number updated']);
}
public function editProductDetails(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'detail' => 'sometimes|string',
        'value' => 'sometimes|string'
    ]);

    if ($validator->fails()) {
        return response()->json(['status'=>false,'errors'=>$validator->errors()],200);
    }

    $detail = ProductInfo::find($id);
    if (!$detail) return response()->json(['status'=>false,'message'=>'Detail not found'],404);

    $detail->update([
        'details_name' => $request->detail ?? $detail->details_name,
        'details_value' => $request->value ?? $detail->details_value
    ]);

    return response()->json(['status'=>true,'message'=>'Product detail updated']);
}

public function updateFullProduct(Request $request, $productId)
{
    try {

        DB::beginTransaction();

        // ------------------------------------------------
        // 0. FIND PRODUCT
        // ------------------------------------------------
        $product = Product::find($productId);
        if (!$product) {
            return response()->json(['status'=>false,'message'=>'Product not found'],404);
        }

        // ------------------------------------------------
        // 1. UPDATE MAIN PRODUCT DATA
        // ------------------------------------------------
        if ($request->has('product')) {

            $validator = Validator::make($request->product, [
                'product_name' => 'sometimes|string|max:255',
                'category' => 'sometimes|integer|exists:categories,id',
                'subcategory' => 'sometimes|integer|exists:subcategories,id',
                'gender' => 'sometimes|string|in:Male,Female,Other,Unisex',
                'description' => 'sometimes|string',
                'is_customizable' => 'sometimes|boolean',
                'is_alter' => 'sometimes|boolean',
                'alter_charge' => 'nullable|numeric|min:1'
            ]);

            if ($validator->fails()) {
                return response()->json(['status'=>false,'errors'=>$validator->errors()],422);
            }

            // Handle alter change
            $oldAlter = (int)$product->is_alter;
            $newAlter = $request->product['is_alter'] ?? $oldAlter;

            if ($oldAlter === 0 && $newAlter === 1) {
                if (!isset($request->product['alter_charge'])) {
                    return response()->json([
                        'status'=>false,
                        'message'=>'alter_charge is required when enabling alter'
                    ],422);
                }
            }

            $product->update($request->product);
        }

        // ------------------------------------------------
        // 2. UPDATE MATERIALS
        // ------------------------------------------------
        if ($request->has('materials')) {

            foreach ($request->materials as $m) {

                $validator = Validator::make($m, [
                    "product_material_id" => "required|integer|exists:product_materials,id",
                    "master_material_id"  => "sometimes|integer|exists:master_materials,id",
                    "one_meter_price"     => "sometimes|numeric|min:1",
                    "material_img"        => "sometimes|string",
                    "action"              => "sometimes|in:0,1"
                ]);

                if ($validator->fails()) {
                    return response()->json(['status'=>false,'errors'=>$validator->errors()],422);
                }

                $pm = ProductMaterial::find($m['product_material_id']);
                if (!$pm || $pm->product_id != $productId) {
                    return response()->json(['status'=>false,'message'=>'Material does not belong to product'],422);
                }

                if (isset($m['action']) && $m['action'] == 1) {
                    $pm->action = 1;
                    $pm->save();
                    continue;
                }

                if (isset($m['master_material_id'])) {
                    $pm->master_material_id = $m['master_material_id'];
                }

                if (isset($m['one_meter_price'])) {
                    $pm->one_meter_price = $m['one_meter_price'];
                }

                if (isset($m['material_img']) && Str::startsWith($m['material_img'],"data:image")) {
                    $decoded = base64_decode(explode(",", $m['material_img'])[1]);
                    $file = "material_" . time() . "_" . Str::random(10) . ".png";
                    Storage::disk("public")->put("materials/" . $file, $decoded);
                    $pm->img_path = "/storage/materials/" . $file;
                }

                $pm->save();
            }
        }

        // ------------------------------------------------
        // 3. UPDATE PRICES
        // ------------------------------------------------
        if ($request->has('prices')) {

            foreach ($request->prices as $p) {

                $validator = Validator::make($p, [
                    'price_id' => 'required|integer|exists:product_prices,id',
                    'size' => 'sometimes|string',
                    'actual_price' => 'sometimes|numeric',
                    'discount_price' => 'nullable|numeric'
                ]);

                if ($validator->fails()) {
                    return response()->json(['status'=>false,'errors'=>$validator->errors()],422);
                }

                $price = ProductPrice::find($p['price_id']);
                if ($price->product_id != $productId) {
                    return response()->json(['status'=>false,'message'=>'Price not part of product'],422);
                }

                $price->update(Arr::only($p, ['size','actual_price','discount_price']));
            }
        }

        // ------------------------------------------------
        // 4. UPDATE SIZE NUMBER
        // ------------------------------------------------
        if ($request->has('product_size_number')) {

            foreach ($request->product_size_number as $sn) {

                $validator = Validator::make($sn, [
                    'id' => 'required|integer|exists:product_size_number,id',
                    'size' => 'sometimes|string',
                    'value' => 'sometimes|numeric'
                ]);

                if ($validator->fails()) {
                    return response()->json(['status'=>false,'errors'=>$validator->errors()],422);
                }

                $record = ProductSizeNumber::find($sn['id']);
                if ($record->product_id != $productId) {
                    return response()->json(['status'=>false,'message'=>'Size number not part of product'],422);
                }

                $record->update(Arr::only($sn, ['size','value']));
            }
        }

        // ------------------------------------------------
        // 5. UPDATE PRODUCT DETAILS
        // ------------------------------------------------
        if ($request->has('product_details')) {

            foreach ($request->product_details as $d) {

                $validator = Validator::make($d, [
                    'id' => 'required|integer|exists:product_info,id',
                    'detail' => 'sometimes|string',
                    'value' => 'sometimes|string'
                ]);

                if ($validator->fails()) {
                    return response()->json(['status'=>false,'errors'=>$validator->errors()],422);
                }

                $info = ProductInfo::find($d['id']);
                if ($info->product_id != $productId) {
                    return response()->json(['status'=>false,'message'=>'Detail not part of product'],422);
                }

                $info->update([
                    'details_name' => $d['detail'] ?? $info->details_name,
                    'details_value' => $d['value'] ?? $info->details_value
                ]);
            }
        }


        // ------------------------------------------------
// 6. UPDATE PRODUCT SIZE + MEASUREMENT VALUES
// ------------------------------------------------
if ($request->has('product_size')) {

    // Get all product size rows
    $existingSizes = ProductSize::where('product_id', $productId)->get();

    // Collect all measurement changes requested
    $requestedChanges = [];

    foreach ($request->product_size as $ps) {
        if (isset($ps['measurement_id'])) {

            $row = $existingSizes->where('id', $ps['id'])->first();

            if ($row && (int)$row->measurement_id !== (int)$ps['measurement_id']) {
                $requestedChanges[$row->measurement_id][] = $ps['measurement_id'];
            }
        }
    }

    // VALIDATION: ensure complete replacement per measurement_id
    foreach ($requestedChanges as $oldMID => $newMIDs) {

        // Must all change to EXACTLY ONE newMID
        $uniqueNew = array_unique($newMIDs);

        if (count($uniqueNew) != 1) {
            return response()->json([
                'status'=>false,
                'message'=>"Measurement ID $oldMID must be changed to ONE consistent id across all sizes."
            ],422);
        }

        $newMID = $uniqueNew[0];

        // Count existing rows
        $existingCount = $existingSizes->where('measurement_id', $oldMID)->count();

        // Count how many of them are included in the request
        $requestedCount = collect($request->product_size)
            ->filter(function($item) use ($oldMID, $existingSizes){
                $row = $existingSizes->where('id',$item['id'])->first();
                return $row && $row->measurement_id == $oldMID;
            })
            ->count();

        // If user did not include ALL rows → REJECT
        if ($requestedCount != $existingCount) {

            return response()->json([
                'status'=>false,
                'message'=>"You must update ALL records where measurement_id = $oldMID. 
Found $requestedCount of $existingCount updates."
            ],422);
        }
    }

    // ---- If validation passed → allow updating ----

    foreach ($request->product_size as $ps) {

        $row = ProductSize::find($ps['id']);
        if (!$row || $row->product_id != $productId) {
            return response()->json([
                'status'=>false,
                'message'=>'Product size record does not belong to this product'
            ],422);
        }

        // Soft delete
        if (isset($ps['action']) && $ps['action'] == 1) {
            $row->action = 1;
            $row->save();
            continue;
        }

        $updateData = [];

        if (isset($ps['size'])) $updateData['size'] = $ps['size'];
        if (isset($ps['measurement_id'])) $updateData['measurement_id'] = $ps['measurement_id'];
        if (isset($ps['details_value'])) $updateData['details_value'] = $ps['details_value'];

        $row->update($updateData);
    }
}



        DB::commit();

        return response()->json([
            "status" => true,
            "message" => "Product updated successfully"
        ]);

    } catch (\Exception $e) {

        DB::rollBack();

        Log::channel("update_error")->error("FULL PRODUCT UPDATE ERROR", [
            "product_id" => $productId,
            "message" => $e->getMessage(),
            "line" => $e->getLine(),
            "input" => $request->all()
        ]);

        return response()->json([
            "status" => false,
            "message" => "Something went wrong",
            "error" => $e->getMessage()
        ]);
    }
}


public function calculateMeasurementAmount(Request $request)
{
    $validator = Validator::make($request->all(), [
        "product_id"            => "required|integer|exists:products,id",
        "product_material_id"   => "required|integer|exists:product_materials,id",

        "measurements"                   => "required|array|min:1",
        "measurements.*.measurement_id"  => "required|integer",
        "measurements.*.inch"            => "required|numeric|min:1"
    ]);

    if ($validator->fails()) {
        return response()->json([
            "status" => false,
            "errors" => $validator->errors()
        ], 422);
    }

    $productId  = $request->product_id;
    $materialId = $request->product_material_id;

    // Validate material belongs to product
    $material = ProductMaterial::where("id", $materialId)
        ->where("product_id", $productId)
        ->first();

    if (!$material) {
        return response()->json([
            "status"  => false,
            "message" => "Invalid material for this product"
        ], 422);
    }

    // Validate measurement IDs
    $allowed = ProductSize::where("product_id", $productId)
        ->pluck("measurement_id")
        ->unique()
        ->toArray();

    $totalMeter = 0;
    $totalAmount = 0;

    foreach ($request->measurements as $m) {

        $mid  = $m["measurement_id"];
        $inch = $m["inch"];

        if (!in_array($mid, $allowed)) {
            return response()->json([
                "status"  => false,
                "message" => "Invalid measurement_id $mid"
            ], 422);
        }

        $meter = $inch * 0.0254;             // convert inch → meter
        $amount = $meter * $material->one_meter_price;

        $totalMeter  += $meter;
        $totalAmount += $amount;
    }

    return response()->json([
        "status" => true,
        "meter"  => round($totalMeter, 4),
        "amount" => round($totalAmount, 2)
    ], 200);
}


public function getProductPrice(Request $request)
{
    // 1. Validation
    $validator = Validator::make($request->all(), [
        'product_id'  => 'required|integer|exists:products,id',
        'material_id' => 'required|integer|exists:product_materials,id',
        'size'        => 'required|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 200);
    }

    try {
        // 2. Query product_prices table
        $priceData = ProductPrice::where('product_id', $request->product_id)
            ->where('material_id', $request->material_id)
            ->where('size', $request->size)
            ->first([
                'id', 
                'product_id', 
                'material_id', 
                'size', 
                'actual_price', 
                'discount_price', 
                'qty',
                'is_out_stock'
            ]);

        if (!$priceData) {
            return response()->json([
                'status' => false,
                'message' => 'Price details not found for the selected combination.'
            ], 200);
        }

        // 3. Return Data
        return response()->json([
            'status' => true,
            'data' => $priceData
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Server Error',
            'error' => $e->getMessage()
        ], 500);
    }
}


public function makeProductOutOfStock(Request $request)
{
    try {
        // 1. Validate the ID
        $validator = Validator::make($request->all(), [
            'product_price_id' => 'required|integer|exists:product_prices,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation Error',
                'errors' => $validator->errors()
            ], 200);
        }

        // 2. Find the Price Record
        $productPrice = ProductPrice::find($request->product_price_id);

        // 3. Update Status
        // We set out_of_stock to '1' AND qty to 0 to keep logic consistent
        $productPrice->update([
            'is_out_stock' => '1'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Product variant marked as Out of Stock successfully.'
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Something went wrong',
            'error' => $e->getMessage()
        ], 500);
    }

    
}

 public function outOfStockReport()
    {
        try {
            // Fetch product prices (variants) where out_of_stock is '1' OR qty is 0
            // We use 'with' to eager load relationships to avoid N+1 query performance issues
            $variants = ProductPrice::with([
                    'product.category',     // Assumes Product model has 'category' relationship
                    'product.subcategory',  // Assumes Product model has 'subcategory' relationship
                    'size',                 // Assumes ProductPrice has 'size' relationship
                    'material'              // Assumes ProductPrice has 'material' relationship
                ])
                ->where('is_out_stock', '1')
                ->orWhere('qty', 0)
                ->get();

            $reportData = $variants->map(function ($variant) {
                // Ensure product exists (in case of orphaned prices)
                $product = $variant->product;
                if (!$product) return null;

                // Get Names safely (checking if relationship loaded or is null)
                // Note: Adjust 'name' to whatever column holds the label in your Categories/Sizes tables
                $categoryName = optional($product->category)->name ?? 'N/A'; 
                $subcategoryName = optional($product->subcategory)->name ?? 'N/A';
                
                // Try to get name from relationship, fallback to raw value if stored directly
                $sizeName = optional($variant->size)->name ?? $variant->size ?? 'N/A';
                $materialName = optional($variant->material)->name ?? $variant->material ?? 'N/A';

                return [
                    'product_name' => $product->product_name,
                    'product_id' => $product->id,
                    'category' => $categoryName,
                    'sub_category' => $subcategoryName,
                    'out_of_stock_product_size' => $sizeName,
                    'material' => $materialName,
                    'price_id' => $variant->id,
                    'qty' => $variant->qty // Should be 0, but good to show
                ];
            })->filter(); // Remove any nulls from orphaned records

            return response()->json([
                'status' => true,
                'message' => 'Out of stock report generated successfully',
                'data' => $reportData->values()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch out of stock report',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    


public function getOutOfStockReport(Request $request)
{
    $validator = Validator::make($request->all(), [
        'vendor_id' => 'required|integer|exists:vendor_login,id'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false, 
            'message' => 'Validation Error', 
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        // 1. Get the raw flat list from DB
        $rawReport = DB::table('product_prices as price')
            ->join('products as p', 'price.product_id', '=', 'p.id')
            ->join('product_materials as pm', 'price.material_id', '=', 'pm.id')
            ->join('master_materials as mm', 'pm.master_material_id', '=', 'mm.id')
            ->where('p.vendor_id', $request->vendor_id)
            ->where(function($query) {
                $query->where('price.qty', '<=', 0)
                      ->orWhere('price.is_out_stock', '1');
            })
            ->select(
                'p.product_id',       // The custom ID (e.g. prod-001)
                'p.product_name',
                'price.size',
                'mm.material_name',
                'price.qty'
            )
            ->get();

        // 2. Group by Product ID using Laravel Collections
        $groupedReport = $rawReport->groupBy('product_id')->map(function ($items) {
            // $items is a collection of all rows for THIS specific product_id
            $firstItem = $items->first();

            return [
                // Product Info (Same for all items in this group)
                'product_id'   => $firstItem->product_id,
                'product_name' => $firstItem->product_name,
                
                // List of specific variants that are out of stock
                'variants'     => $items->map(function ($variant) {
                    return [
                        'size'          => $variant->size,
                        'material_name' => $variant->material_name,
                        'qty'           => $variant->qty
                    ];
                })->values()
            ];
        })->values(); // Reset array keys to be 0, 1, 2...

        return response()->json([
            'status' => true,
            'count' => $groupedReport->count(),
            'data' => $groupedReport
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error fetching report',
            'error' => $e->getMessage()
        ], 500);
    }
}


public function removeOutOfStock(Request $request)
{
    // 1. Validation
    $validator = Validator::make($request->all(), [
        'price_id' => 'required|integer|exists:product_prices,id',
        'qty'      => 'nullable|integer|min:1' // Optional, but must be > 0 if provided
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        // 2. Find the Price Record
        $priceRecord = ProductPrice::find($request->price_id);

        // 3. Check Logic
        // CASE A: User provided a new Quantity in this request
        if ($request->filled('qty')) {
            $priceRecord->update([
                'qty' => $request->qty,
                'is_out_stock' => '0' // Mark as Available
            ]);

            return response()->json([
                'status' => true,
                'message' => 'Stock updated and marked as Available.'
            ], 200);
        }

        // CASE B: No Quantity provided, check Database Quantity
        if ($priceRecord->qty > 0) {
            // Stock exists, just flip the switch
            $priceRecord->update(['is_out_stock' => '0']);

            return response()->json([
                'status' => true,
                'message' => 'Product is now marked as Available.'
            ], 200);
        } else {
            // CASE C: Stock is 0 and no new Qty provided -> ASK FOR QTY
            return response()->json([
                'status' => false,
                'require_qty' => true, // Flag for frontend to show input box
                'message' => 'Current stock is 0. Please provide quantity.'
            ], 200);
        }

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error updating status',
            'error' => $e->getMessage()
        ], 500);
    }
}


public function getFilterMetaData()
{
    // 1. Get All Active Categories
    $categories = \App\Models\Category::where('action', '0')
        ->select('id', 'name')
        ->get();

    // 2. Get All Active Subcategories
    // We select category_id too, so we can filter them in frontend if needed
    $subcategories = \App\Models\Subcategory::where('action', '0')
        ->select('id', 'category_id', 'name')
        ->get();

    // 3. Get All Vendors
    $vendors = \App\Models\VendorLogin::where('action', '0') // Assuming you have an action column
        ->select('id', 'shop_name', 'username', 'vendor_type')
        ->get()
        ->map(function($v) {
            return [
                'id' => $v->id,
                'name' => $v->vendor_type == 2 ? $v->username : $v->shop_name
            ];
        });

    return response()->json([
        'status' => true,
        'data' => [
            'categories' => $categories,
            'subcategories' => $subcategories,
            'vendors' => $vendors
        ]
    ]);
}

}
