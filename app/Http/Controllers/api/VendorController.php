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

use App\Models\Subcategory;
use App\Models\Category;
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
        $vendor = VendorLogin::find($id);

        if (!$vendor) {
            return response()->json(['message' => 'Vendor not found'], 404);
        }

        // Validation rules only for fields provided
        $validationRules = [
            'email'      => 'sometimes|email|unique:vendor_login,email,' . $id,
            'password'   => 'sometimes|string|min:8',   // No hashing
            'mobile_no'  => 'sometimes|string|max:15|unique:vendor_login,mobile_no,' . $id,
            'img_path'   => 'sometimes|string',
            'specialists' => 'sometimes|array',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Only update fields that exist
        $fields = [
            'email',
            'username',
            'mobile_no',
            'shop_name',
            'gst_no',
            'pan_no',
            'address',
            'pincode',
            'approval_status',
            'is_customization',
            'in_designer',
            'description'
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $vendor->$field = $request->$field;
            }
        }

        // PASSWORD UPDATE (plain text)
        if ($request->has('password')) {
            $vendor->password = $request->password;
        }

        // Base64 IMAGE update
        if ($request->has('img_path')) {

            $base64 = preg_replace('#^data:image/\w+;base64,#i', '', $request->img_path);
            $decoded = base64_decode($base64);

            if (!$decoded) {
                return response()->json(['error' => 'Invalid base64 image'], 400);
            }

            $filename = 'images/' . uniqid() . '.png';
            file_put_contents(public_path($filename), $decoded);

            $vendor->img_path = $filename;
        }

        $vendor->save();

        // Specialities update
        if ($request->has('specialists')) {

            DesignerSpecialities::where('vendor_id', $vendor->id)->delete();

            foreach ($request->specialists as $spec) {
                DesignerSpecialities::create([
                    'vendor_id' => $vendor->id,
                    'speciality_name' => $spec
                ]);
            }
        }

        return response()->json([
            'message' => 'Vendor updated successfully',
            'data' => $vendor
        ]);
    }


    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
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


    public function getVendorCartItems(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer|exists:vendor_login,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // Fetch items filtered by vendor_id
            $cartItems = UserCart::where('vendor_id', $request->vendor_id)
                ->where('action', '!=', '1') // Only active items
                ->with([
                    'user', // Eager load Customer (UserLogin)
                    'priceRelation.product',
                    'priceRelation.material.masterMaterial'
                ])
                ->orderBy('c_date', 'desc') // Latest first
                ->get();

            if ($cartItems->isEmpty()) {
                return response()->json([
                    'status'  => "false",
                    'message' => 'No active cart items found for this vendor'
                ], 200);
            }

            $data = $cartItems->map(function ($cart) {
                $priceData = $cart->priceRelation;
                if (!$priceData) return null;

                $product  = $priceData->product;
                $material = $priceData->material;
                $customer = $cart->user; // From the new relationship

                return [
                    'cart_id'        => $cart->id,
                    'customer_name'  => optional($customer)->username ?? 'Guest/Unknown', // Adjust 'username' to your actual User column
                    'customer_phone' => optional($customer)->phone_no ?? '', // Optional: Adjust column name

                    'product_name'   => optional($product)->product_name,
                    'image'          => "http://3.7.112.78/bespoke/public" . optional($product)->main_image,

                    'qty'            => $cart->cart_qty,
                    'size'           => $priceData->size,
                    'material_name'  => optional($material)->materail_name, // Accessor spelling

                    'unit_price'     => $priceData->discount_price,
                    'total_price'    => $priceData->discount_price * $cart->cart_qty,

                    'added_date'     => $cart->c_date,
                ];
            })->filter()->values();

            return response()->json([
                'status'  => "true",
                'message' => 'Vendor cart items retrieved',
                'data'    => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'false',
                'message' => 'Error fetching data',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getCartMetrics(Request $request)
    {
        // 1. Validate Vendor ID
        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer|exists:vendor_login,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // 2. Fetch active cart items for this vendor
            // We eagerly load the product price and product details to avoid N+1 queries
            $cartItems = UserCart::where('vendor_id', $request->vendor_id)
                ->where('action', '!=', '1') // Only active items
                ->with(['priceRelation.product'])
                ->get();

            if ($cartItems->isEmpty()) {
                return response()->json([
                    'status'  => "false",
                    'message' => 'No data found for this vendor'
                ], 200);
            }

            // 3. Grouping Logic (Category -> Subcategory)
            // We use a temporary array to accumulate sums
            $matrix = [];

            foreach ($cartItems as $item) {
                $priceData = $item->priceRelation;

                // Skip if product/price data is missing (deleted)
                if (!$priceData || !$priceData->product) continue;

                $product = $priceData->product;
                $catId   = $product->category;
                $subId   = $product->subcategory;

                // Calculate Line Total (Price * Qty)
                $amount = $priceData->actual_price * $item->cart_qty;

                // Initialize Array Keys if they don't exist
                if (!isset($matrix[$catId])) {
                    $matrix[$catId] = [
                        'total_amount' => 0,
                        'subcategories' => []
                    ];
                }

                if (!isset($matrix[$catId]['subcategories'][$subId])) {
                    $matrix[$catId]['subcategories'][$subId] = [
                        'amount' => 0,
                        'qty_count' => 0
                    ];
                }

                // Accumulate Data
                $matrix[$catId]['total_amount'] += $amount;
                $matrix[$catId]['subcategories'][$subId]['amount'] += $amount;
                $matrix[$catId]['subcategories'][$subId]['qty_count'] += $item->cart_qty;
            }

            // 4. Formatting the Output (Fetching Names)
            $finalReport = [];

            foreach ($matrix as $catId => $catData) {

                // Fetch Category Name
                $category = Category::find($catId);
                $catName  = $category ? $category->name : 'Unknown Category';

                $formattedSubcats = [];

                foreach ($catData['subcategories'] as $subId => $subData) {
                    // Fetch Subcategory Name
                    $subcategory = Subcategory::find($subId);
                    $subName     = $subcategory ? $subcategory->name : 'Unknown Subcategory';

                    $formattedSubcats[] = [
                        'subcategory_name' => $subName,
                        'total_qty'        => $subData['qty_count'],
                        'total_amount'     => number_format($subData['amount'], 2, '.', '')
                    ];
                }

                $finalReport[] = [
                    'category_name' => $catName,
                    'category_total_amount' => number_format($catData['total_amount'], 2, '.', ''),
                    'subcategories' => $formattedSubcats
                ];
            }

            return response()->json([
                'status' => "true",
                'message' => 'Cart metrics generated successfully',
                'data' => $finalReport
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'false',
                'message' => 'Error generating metrics',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function vendorList(Request $request)
    {
        $query = VendorLogin::query();

        // Filter: vendor_type
        if ($request->has('vendor_type')) {
            $query->where('vendor_type', $request->vendor_type);
        }

        // Filter: approval_status
        if ($request->has('approval_status')) {
            $query->where('approval_status', $request->approval_status);
        }

        // Filter: is_banned
        if ($request->filled('is_banned')) {
            $query->where('is_banned', (string)$request->is_banned);
        }


        //Filter: banned_remarks (search filter optional)
        // if ($request->has('banned_remarks')) {
        //     $query->where('banned_remarks', 'LIKE', '%' . $request->banned_remarks . '%');
        // }

        // Date Range: from + to
        if ($request->from_date && $request->to_date) {
            $from = date('Y-m-d 00:00:00', strtotime($request->from_date));
            $to   = date('Y-m-d 23:59:59', strtotime($request->to_date));
            $query->whereBetween('created_at', [$from, $to]);
        }

        // Only from_date
        if ($request->from_date && !$request->to_date) {
            $from = date('Y-m-d 00:00:00', strtotime($request->from_date));
            $query->where('created_at', '>=', $from);
        }

        // Only to_date
        if (!$request->from_date && $request->to_date) {
            $to = date('Y-m-d 23:59:59', strtotime($request->to_date));
            $query->where('created_at', '<=', $to);
        }

        // Pagination
        $vendors = $query->orderBy('id', 'desc')->paginate(10);

        // Format Response 
        $vendors->getCollection()->transform(function ($vendor) {
            return [
                'id' => $vendor->id,
                'shop_name' => $vendor->shop_name,
                'username' => $vendor->username,
                'mobile_no' => $vendor->mobile_no,
                'email' => $vendor->email,
                'img_path' => $vendor->img_path,
                'approval_status' => $vendor->approval_status,
                'is_banned' => $vendor->is_banned,
                'banned_remarks' => $vendor->banned_remarks,
            ];
        });

        return response()->json([
            'status' => true,
            'message' => 'Vendor list fetched successfully',
            'data' => $vendors
        ]);
    }

    public function vendorDetails($id)
    {
        // Fetch vendor
        $vendor = VendorLogin::find($id);

        if (!$vendor) {
            return response()->json([
                'status' => false,
                'message' => 'Vendor not found'
            ], 404);
        }

        // Format response (all fields)
        $data = [
            'id' => $vendor->id,
            'shop_name' => $vendor->shop_name,
            'username' => $vendor->username,
            'mobile_no' => $vendor->mobile_no,
            'email' => $vendor->email,
            'img_path' => $vendor->img_path,
            'address' => $vendor->address,
            'pincode' => $vendor->pincode,
            'vendor_type' => $vendor->vendor_type,
            'gst_no' => $vendor->gst_no,
            'pan_no' => $vendor->pan_no,
            'approval_status' => $vendor->approval_status,
            'is_customization' => $vendor->is_customization,
            'c_date' => $vendor->c_date,
            'password' => $vendor->password,
            'genders' => $vendor->genders,
            'in_designer' => $vendor->in_designer,
            'description' => $vendor->description,
            'title' => $vendor->title,
            'rating' => $vendor->rating,
            'fcm' => $vendor->fcm,
            'decline_remarks' => $vendor->decline_remarks,
            'created_at' => $vendor->created_at,
            'updated_at' => $vendor->updated_at,
            'action' => $vendor->action,
        ];

        return response()->json([
            'status' => true,
            'message' => 'Vendor details fetched successfully',
            'data' => $data
        ]);
    }

    public function bulkApprovalUpdate(Request $request)
    {
        // Validate input
        $request->validate([
            'vendor_ids' => 'required|array',
            'vendor_ids.*' => 'integer|exists:vendor_login,id',
            'approval_status' => 'required|in:0,1,2'
        ]);
        $approvalStatus = (string)$request->approval_status;
        // Update in single query
        VendorLogin::whereIn('id', $request->vendor_ids)
            ->update(['approval_status' => $approvalStatus]);

        return response()->json([
            'status' => true,
            'message' => 'Vendor approval status updated successfully',
            'updated_ids' => $request->vendor_ids
        ]);
    }
}
