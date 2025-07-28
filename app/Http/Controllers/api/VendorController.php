<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Models\VendorLogin;
use App\Models\UserLogin;
use App\Models\DesignerWishlist;
use App\Models\UserCart;


use App\Models\ShopWishlist;
use App\Models\DesignerSpecialities;
use App\Models\UserFavourites;
use App\Models\SaleOrder;


use App\Models\Product;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;  // Import the Validator facade

class VendorController extends Controller
{
    public function store(Request $request)
    {

        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:255',
            'mobile_no' => 'required|string|max:15',
            'email' => 'required|email',
            'type' => 'required',
            'shop_name' => 'required',
        ]);

        // If validation fails, return errors
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ]); // 422 Unprocessable Entity for validation errors
        }

        $existingUserByEmail = VendorLogin::where('email', $request->email)
            ->whereNull('password')
            ->first();

        if ($existingUserByEmail) {
            // Update the mobile number and generate a new OTP
            $otp = rand(100000, 999999); // Generate OTP
            $existingUserByEmail->username = $request->username;
            $existingUserByEmail->mobile_no = $request->mobile_no; // Update the mobile number
            $existingUserByEmail->otp = $otp;
            $existingUserByEmail->vendor_type = $request->type;
            $existingUserByEmail->shop_name = $request->shop_name;
            $existingUserByEmail->save();

            // Send OTP via email
            $this->sendOtpEmail($existingUserByEmail->email, $otp);

            return response()->json([
                'status' => 'true',
                'message' => 'Mobile number updated and OTP sent to your email.',
                'data' => [
                    'id' => $existingUserByEmail->id,
                    'username' => $existingUserByEmail->username,
                    'mobile_no' => $existingUserByEmail->mobile_no,
                    'email' => $existingUserByEmail->email,
                    'otp' => "" . $otp, // Explicitly include OTP in the response
                ]
            ], 200);
        }


        // Check if the mobile number already exists
        $existingUserByMobile = VendorLogin::where('mobile_no', $request->mobile_no)->first();


        // If the user already exists and has a password set
        if ($existingUserByMobile && !empty($existingUserByMobile->password)) {
            return response()->json([
                'status' => 'false',
                'message' => 'Account already exists with a password.',
            ], 200);
        }

        // If the user exists but doesn't have a password (update OTP)
        if ($existingUserByMobile) {
            $otp = rand(100000, 999999); // Generate OTP
            $existingUserByMobile->email = $request->email;
            $existingUserByMobile->username = $request->username;
            $existingUserByMobile->otp = $otp;
            $existingUserByMobile->vendor_type = $request->type;
            $existingUserByEmail->shop_name = $request->shop_name;
            $existingUserByMobile->save();

            // Send OTP via email
            $this->sendOtpEmail($request->email, $otp);

            return response()->json([
                'status' => 'true',
                'message' => 'OTP has been updated and sent to your email.',
                'otp' => $otp, // Optional: Remove OTP in production for security reasons
            ], 200);
        }

        $otp = rand(100000, 999999); // Generate OTP
        $user = new VendorLogin();
        $user->username = $request->username;
        $user->mobile_no = $request->mobile_no;
        $user->email = $request->email;
        $user->vendor_type = $request->type;
        $user->shop_name = $request->shop_name;

        $user->otp = $otp; // Save OTP
        $user->save();

        // Send OTP via email
        $this->sendOtpEmail($request->email, $otp);

        // Add OTP to user object for response
        $user->otp = $otp; // You can explicitly add OTP here (even though it was already saved)

        // Return the newly created user along with OTP in data
        return response()->json([
            'status' => 'true',
            'message' => 'User created successfully',
            'data' => [
                'id' => $user->id,
                'username' => $user->username,
                'mobile_no' => $user->mobile_no,
                'email' => $user->email,
                'otp' => "" . $user->otp, // Explicitly add OTP to response
            ]
        ]);
    }

    protected function sendOtpEmail($email, $otp)
    {


        $data = [
            'otp' => $otp,
        ];

        Mail::raw("Your OTP is: $otp. It is valid for 10 minutes.", function ($message) use ($email) {
            $message->to($email)
                ->subject('Password Reset OTP');
        });
    }

    public function update(Request $request, $id)
    {

        // Find the vendor by ID
        $vendor = VendorLogin::find($id);

        // Check if the vendor exists
        if (!$vendor) {
            return response()->json(['message' => 'Vendor not found'], 404);
        }

        // Initialize validation rules
        $validationRules = [];

        // If 'email' is provided, validate it
        if ($request->has('email')) {
            $validationRules['email'] = 'required|email|unique:vendor_login,email,' . $id; // Ignore current email
        }

        // If 'password' is provided, validate it
        if ($request->has('password')) {
            $validationRules['password'] = 'required|string|min:8';
        }

        // If 'mobile' is provided, validate it
        if ($request->has('mobile_no')) {
            $validationRules['mobile_no'] = 'required|string|max:15|unique:vendor_login,mobile_no,' . $id; // Ignore current mobile
        }

        // Perform validation
        $validator = Validator::make($request->all(), $validationRules);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ]);
        }

        // If 'email' is provided, update it
        if ($request->has('email')) {
            $vendor->email = $request->email;
        }

        // If 'image_path' is provided, update it
        if ($request->has('img_path')) {
            // Decode Base64 image
            $base64Image = $request->img_path;

            // Remove the Base64 header if it exists (e.g., "data:image/png;base64,") and decode the data
            $base64Image = preg_replace('#^data:image/\w+;base64,#i', '', $base64Image);

            // Check if base64Image is not empty after removal of the header
            if (!empty($base64Image)) {
                $imageData = base64_decode($base64Image, true); // Ensure strict decoding

                // Check if the decoding was successful
                if ($imageData === false) {
                    // Handle decoding failure
                    return response()->json(['error' => 'Base64 decoding failed'], 400);
                }

                // Generate a unique filename for the image
                $filename = 'images/' . uniqid() . '.png';

                // Define the full path to save the image in the 'public/images' directory
                $filePath = public_path($filename);

                // Store the decoded image in the 'public/images' directory
                if (file_put_contents($filePath, $imageData) === false) {
                    // Handle file writing failure
                    return response()->json(['error' => 'Failed to save image'], 500);
                }

                // Update the vendor's image path to the relative path
                $vendor->img_path = $filename; // Save only the relative path to store in the database

                // Optionally, save the vendor record
                $vendor->save();
            } else {
                // Handle invalid Base64 image format
                return response()->json(['error' => 'Invalid base64 string']);
            }
        }

        // If 'password' is provided, hash and update it
        if ($request->has('password')) {
            $vendor->password = $request->password;
        }

        // If 'username' is provided, update it
        if ($request->has('username')) {
            $vendor->username = $request->username;
        }

        // If 'mobile_no' is provided, update it
        if ($request->has('mobile_no')) {
            $vendor->mobile_no = $request->mobile_no;
        }

        // If 'shop_name' is provided, update it
        if ($request->has('shop_name')) {
            $vendor->shop_name = $request->shop_name;
        }

        // If 'gst_no' is provided, update it
        if ($request->has('gst_no')) {
            $vendor->gst_no = $request->gst_no;
        }

        // If 'pan_no' is provided, update it
        if ($request->has('pan_no')) {
            $vendor->pan_no = $request->pan_no;
        }

        // If 'address' is provided, update it
        if ($request->has('address')) {
            $vendor->address = $request->address;
        }

        // If 'pincode' is provided, update it
        if ($request->has('pincode')) {
            $vendor->pincode = $request->pincode;
        }

        // If 'approval_status' is provided, update it
        if ($request->has('approval_status')) {
            $vendor->approval_status = $request->approval_status;
        }

        // If 'is_customization' is provided, update it
        if ($request->has('is_customization')) {
            $vendor->is_customization = $request->is_customization;
        }

        // If 'in_designer' is provided, update it
        if ($request->has('in_designer')) {
            $vendor->in_designer = $request->in_designer;
        }

        // If 'description' is provided, update it
        if ($request->has('description')) {
            $vendor->description = $request->description;
        }

        // Save the updated vendor
        $vendor->save();


        if ($request->has('specialists')) {
            $specialists = $request->specialists; // Expecting an array of specialist names or IDs


            // Remove existing entries for this vendor
            DesignerSpecialities::where('vendor_id', $vendor->id)->delete();

            foreach ($specialists as $specialist) {
                DesignerSpecialities::create([
                    'vendor_id' => $vendor->id,
                    'speciality_name' => $specialist, // Adjust according to your table structure
                ]);
            }
        }


        return response()->json(['message' => 'Vendor updated successfully', 'data' => $vendor], 200);
    }

    public function login(Request $request)
    {

        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Find the vendor by email
        $vendor = VendorLogin::where('email', $request->email)->where('password', $request->password)->first();

        // Check if the vendor exists
        if (!$vendor) {
            return response()->json(['status' => 'false', 'message' => 'Vendor not found']);
        }



        // If successful, you can return some kind of success response, e.g., a token or vendor data
        return response()->json(['status' => 'true', 'message' => 'Login successful', 'vendor' => $vendor], 200);
    }

    public function sendOtp(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 400);
        }

        // Find vendor by email
        $vendor = VendorLogin::where('email', $request->email)->first();

        if (!$vendor) {
            return response()->json(['message' => 'Vendor not found'], 404);
        }

        // Generate a 6-digit OTP
        $otp = random_int(100000, 999999);

        // Save OTP and its expiration time (e.g., 10 minutes) in the database
        $vendor->otp = $otp;
        $vendor->otp_expires_at = now()->addMinutes(10);
        $vendor->save();

        // Send OTP to email
        Mail::raw("Your OTP is: $otp. It is valid for 10 minutes.", function ($message) use ($vendor) {
            $message->to($vendor->email)
                ->subject('Password Reset OTP');
        });

        return response()->json(['status' => 'true', 'message' => 'OTP sent to email successfully ', 'otp' => $otp], 200);
    }

    public function verifyOtpAndResetPassword(Request $request)
    {
        // Use the Validator facade to validate the input
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',

            'new_password' => 'required|string|min:8',
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ]);
        }

        // Find vendor by email
        $vendor = VendorLogin::where('email', $request->email)->first();

        if (!$vendor) {
            return response()->json(['status' => 'false', 'message' => 'Vendor not found']);
        }



        $vendor->password = $request->new_password;
        $vendor->otp = null;
        $vendor->otp_expires_at = null;
        $vendor->save();

        return response()->json(['status' => 'true', 'message' => 'Password reset successfully']);
    }

    public function shoplistview(Request $request)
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

        // Fetch vendors
        $shoplist = VendorLogin::select('id', 'shop_name', 'img_path', 'is_customization', 'title', 'rating')
            ->where('action', '0')
            ->where('vendor_type', '1')
            ->where('approval_status', '1')
            ->get();

        // Check if any vendors exist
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
            $shop->img_path = $shop->img_path ? $baseImageUrl . $shop->img_path : null;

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

            return $shop;
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $shoplist
        ]);
    }

    public function shopProductList(Request $request)
{
    // Validate shop_id
    if (!$request->has('shop_id')) {
        return response()->json([
            'status' => 'false',
            'message' => 'Shop ID is required.',
            'data' => []
        ]);
    }

    $shop_id = $request->shop_id;
    $user_id = $request->user_id ?? null; // Optional user ID

    // Check if shop exists
    $shop = VendorLogin::select('id', 'shop_name', 'img_path', 'is_customization', 'title', 'rating')
        ->where('id', $shop_id)
        ->where('action', '0')
        ->where('vendor_type', '1')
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

    // Fetch products of the shop with join to get category and subcategory names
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
        // Check if the product exists in the sale_order table (bestseller)
        $product->bestseller = SaleOrder::where('product_id', $product->id)
            ->where('action', '0')  // Ensure the sale order is active
            ->exists();

        return $product;
    });

    // Get user's favorite product IDs if user_id is provided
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
        // Prepend base URL to the product image path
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

    $shop->products = $products;
    return response()->json([
        'status' => 'true',
        'message' => 'Data retrieved successfully.',
        'shop' => $shop,
    ]);
}

}
