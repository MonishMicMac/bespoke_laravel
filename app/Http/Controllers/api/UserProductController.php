<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\SaleOrder;
use App\Models\UserCart;
use App\Models\CartAddon;
use App\Models\UserFavourites;
use App\Models\Category;
use App\Models\Subcategory;
use App\Models\VendorLogin;


use DB;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserProductController extends Controller
{
    public function getProductDetails(Request $request)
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
            'materials'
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

        // Get the products
        $products = $query->get();

        if ($products->isEmpty()) {
            return response()->json(['status' => 'false', 'message' => 'no data']);
        }

        // Base URL for images
        $baseUrl = 'http://3.7.112.78/bespoke/public';
        $products->each(function ($product) use ($baseUrl, $request) {
            // Initialize images array
            $images = [];

            // Add main image if it exists
            if (!empty($product->main_image)) {
                $images[] = $baseUrl . $product->main_image;
            }

            // Add images from the product's images relation
            $product->images->each(function ($image) use ($baseUrl, &$images) {
                $images[] = $baseUrl . $image->image_url;
            });

            // Add the images array to the product
            $product->all_images = $images;

            // Process addons and addon images
            $product->addons->each(function ($addon) use ($baseUrl) {
                // Initialize an empty array to store the addon images
                $addonImageUrls = [];

                // Loop through the addon images and collect their URLs
                $addon->addonImages->each(function ($addonImage) use ($baseUrl, &$addonImageUrls) {
                    if (!empty($addonImage->images)) {
                        // Append the full image URL to the array
                        $addonImageUrls[] = $baseUrl . $addonImage->images;
                    }
                });

                // Attach the collected addon image URLs to the addon
                $addon->addon_image_urls = $addonImageUrls;
                unset($addon->addonImages);
            });


            // Initialize cart details and favorite status
            $cartDetails = null;
            $isFavorite = false;

            // Process cart details and favorite status if user_id is provided
            if ($request->has('user_id')) {
                $cartItems = UserCart::where('user_id', $request->user_id)
                    ->where('product_id', $product->id)
                    ->get();

                // if ($cartItem) {
                //     $cartDetails = [

                //         'cart_qty' => $cartItem->cart_qty,
                //         'cart_size' => $cartItem->size,
                //         'cart_addons' => CartAddon::where('cart_id', $cartItem->id)->get()->map(function ($addon) {
                //             return [
                //                 'addon_id' => $addon->addon_id,
                //                 'amount' => $addon->amount
                //             ];
                //         }),

                //     ];
                // } else {
                //     $cartDetails = [

                //         'cart_qty' => null,
                //         'cart_size' => null,
                //         'cart_addons' => null
                //     ];
                // }
                if ($cartItems->isNotEmpty()) {
                    $cartDetails = $cartItems->map(function ($cartItem) {
                        return [
                            'cart_qty' => $cartItem->cart_qty,
                            'cart_size' => $cartItem->size,
                            'cart_materialid' => $cartItem->material_id,

                            'cart_addons' => CartAddon::where('cart_id', $cartItem->id)
                                ->get()
                                ->map(function ($addon) {
                                    return [
                                        'addon_id' => $addon->add_on_id,
                                        // 'amount' => $addon->amount
                                    ];
                                }),
                        ];
                    });
                } else {
                    $cartDetails = [];
                }
                $sizeCheck = $request->has('size') ? $request->size : null;

                $favorite = UserFavourites::where('user_id', $request->user_id)
                    ->where('product_id', $product->id)
                    ->when($sizeCheck, function ($query) use ($sizeCheck) {
                        return $query->where('size', $sizeCheck);
                    })
                    ->exists();

                $isFavorite = $favorite;


                if ($cartItems->isNotEmpty()) {
                    $product->iscarted = true;
                } else {
                    $product->iscarted = false;
                }
            }

            // Attach cart details and favorite status to the product
            $product->cart_details = $cartDetails;
            $product->wishlist = $isFavorite;


            // Fetch category and subcategory correctly
            $category = Category::where('id', $product->category)->first();
            $subcategory = Subcategory::where('id', $product->subcategory)->first();

            $product->category_name = $category ? $category->name : null;
            $product->subcategory_name = $subcategory ? $subcategory->name : null;
            $product->discount_percentage = round((($product->actual_price - $product->offer_price) / $product->actual_price) * 100);


            // Manually group product sizes by size
            $groupedSizes = [];
            foreach ($product->productSizes as $size) {
                if (!isset($groupedSizes[$size->size])) {
                    $groupedSizes[$size->size] = [];
                }
                $groupedSizes[$size->size][] = [
                    'detail_name' => $size->detail_name,
                    'details_value' => $size->details_value
                ];
            }

            // Create a separate array for the formatted productsize
            $formattedProductSize = [];
            foreach ($groupedSizes as $size => $details) {
                $formattedProductSize[] = [
                    'size' => $size,
                    'details' => $details
                ];
            }

            // Add the formatted sizes to the product object in a separate field
            $product->formatted_productsize = $formattedProductSize;


            $materials = [];

            // Collect materials data
            foreach ($product->materials as $material) {
                $materials[] = [
                    'id' => $material->id,
                    'material_name' => $material->material_name,
                    'price' => $material->price,
                    'img_path' => $baseUrl . $material->img_path,
                ];
            }

            $product->material_data = $materials;
            unset($product->materials);
            unset($product->category);
            unset($product->subcategory);
            unset($product->main_image);
            unset($product->images);
            unset($product->productSizes);
            // Check if product is a best seller
            $sale_order = SaleOrder::where('product_id', $product->id)->first();
            if ($sale_order != null) {
                $product->bestseller = true;
            } else {
                $product->bestseller = false;
            }


            $reviews = DB::table('customer_reviews')
                ->leftJoin('user_login', 'customer_reviews.user_id', '=', 'user_login.id')
                ->leftJoin('review_images', 'review_images.customer_review_id', '=', 'customer_reviews.id')
                ->whereIn('customer_reviews.product_id', explode(',', $product->id))
                ->select(
                    'customer_reviews.id',
                    'customer_reviews.rating',
                    'customer_reviews.comments',
                    'customer_reviews.user_id',
                    'customer_reviews.review_date',
                    'user_login.username as username',
                    DB::raw('GROUP_CONCAT(CONCAT("storage/", review_images.image_path)) as review_images') // Concatenate review images with storage path
                )
                ->groupBy(
                    'customer_reviews.id',
                    'customer_reviews.rating',
                    'customer_reviews.comments',
                    'customer_reviews.review_date',
                    'user_login.username'
                )
                ->get()
                ->map(function ($review) {
                    return [
                        'id' => $review->id,
                        'user_id' => $review->user_id,
                        'rating' => $review->rating,
                        'comments' => $review->comments,
                        'review_date' => $review->review_date,
                        'username' => $review->username,
                        'review_images' => $review->review_images ? array_map(fn($img) => asset($img), explode(',', $review->review_images)) : []
                    ];
                });
            $product->reviews = $reviews;
        });




        // You can return the data as usual
        return response()->json([
            'status' => 'true',
            'data' => $products
        ]);
    }
    public function addcart(Request $request)
    {
        // Validate the request inputs
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:user_login,id',
            'product_id' => 'required|integer|exists:products,id',
            'material_id' => 'nullable',
            'qty' => 'required|integer|min:1',
            'size' => 'required|string|max:5|exists:product_size_details,size,product_id,' . $request->product_id,
            'addon_id' => 'nullable|string',
        ]);

        // Return validation errors if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // Check if the user already has the product in the cart with the specified size
            $cartItem = UserCart::where('user_id', $request->user_id)
                ->where('product_id', $request->product_id)
                ->where('size', $request->size)
                ->first();

            // If the product is already in the cart, update the quantity
            if ($cartItem) {
                $cartItem->cart_qty = $request->qty; // Increase the quantity
                $cartItem->save();
            } else {
                // If the product is not in the cart, create a new cart entry
                $cartItem = UserCart::create([
                    'user_id' => $request->user_id,
                    'product_id' => $request->product_id,
                    'material_id' => $request->material_id,
                    'size' => $request->size,
                    'cart_qty' => $request->qty,
                ]);
            }

            if ($request->filled('addon_id')) {


                // Split the comma-separated addon_id string into an array
                $addonIds = explode(',', $request->addon_id);

                // Loop through each addon_id and add it to the CartAddon table
                foreach ($addonIds as $addonId) {
                    // Ensure the addon_id is valid (you can add validation if needed)
                    CartAddon::updateOrCreate(
                        [
                            'cart_id' => $cartItem->id,
                            'add_on_id' => $addonId,
                        ]
                    );
                }
            }
            $user_id = $request->user_id;

            $cartItems = UserCart::where('user_id', $user_id)
                ->with([
                    'material:id,material_name,price,img_path', // Get material details
                    'product' => function ($query) {
                        $query->select('id', 'product_name', 'main_image', 'rating', 'actual_price', 'offer_price', 'is_customizable', 'category', 'subcategory', 'vendor_id')
                            ->with([
                                'images:id,product_id,image_url' // ✅ Fetch all product images
                            ]);
                    },
                    'cartAddons.productAddon:id,name,amount,action' // Get active add-on details
                ])
                ->select('id', 'product_id', 'material_id', 'cart_qty', 'size')
                ->get();


            $formattedCart = $cartItems->map(function ($cart) use ($user_id) {
                $product = $cart->product;
                $material = $cart->material;

                $vendor_id = $product->vendor_id;
                $vendor_details = VendorLogin::where('id', $vendor_id)->first();


                // ✅ Fetch Category & Subcategory using product's category ID
                $category = Category::where('id', optional($product)->category)->first();
                $subcategory = Subcategory::where('id', optional($product)->subcategory)->first();

                // ✅ Check if product is in user's favorites
                $is_favorite = UserFavourites::where('product_id', optional($product)->id)
                    ->where('user_id', $user_id)
                    ->exists(); // This returns true or false

                return [
                    'cart_id' => $cart->id,
                    'product_id' => optional($product)->id,

                    'vendor_name' => $vendor_details->username,
                    'vendor_id' => "" . $vendor_details->id,
                    'vendor_image' => "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path,


                    'product_name' => optional($product)->product_name,
                    'image' => "http://3.7.112.78/bespoke/public" . optional($product)->main_image,
                    'all_images' => optional($product)->images->map(function ($image) {
                        return "http://3.7.112.78/bespoke/public" . $image->image_url;
                    }),
                    'cart_qty' => $cart->cart_qty,
                    'size' => $cart->size,
                    'rating' => optional($product)->rating ?? 0,
                    'actual_price' => optional($product)->actual_price,
                    'offer_price' => optional($product)->offer_price,
                    'is_customizable' => optional($product)->is_customizable ? true : false,

                    'category' => optional($category)->name,
                    'sub_category' => optional($subcategory)->name,
                    'isWishlisted' => $is_favorite, // ✅ Added this to show if the product is in favorites
                    'material' => [
                        'material_id' => optional($material)->id,
                        'material_name' => optional($material)->material_name,
                        'material_price' => optional($material)->price,
                        'material_image' => "http://3.7.112.78/bespoke/public" . optional($material)->img_path
                    ],
                    'addons' => $cart->cartAddons->map(function ($addon) {
                        return [
                            'addon_id' => $addon->add_on_id,
                            'addon_name' => optional($addon->productAddon)->name,
                            'addon_amount' => optional($addon->productAddon)->amount
                        ];
                    })->filter()
                ];
            });
            // Return success response with cart item details
            return response()->json([
                'status' => 'true',
                'message' => 'Product added to cart successfully',
                'data' => $formattedCart,
            ], 200);
        } catch (\Exception $e) {
            // Handle any errors during the process
            return response()->json([
                'status' => 'false',
                'message' => 'Failed to add product to cart',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function editCart(Request $request)
    {
        // Validate the request inputs
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:user_login,id',
            'cart_id' => 'required|integer|exists:user_cart_items,id',
            'qty' => 'required|integer|min:1',
            'size' => 'nullable|string|max:5',
            'addon_id' => 'nullable|integer|exists:product_addon,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // Find the cart item that needs to be edited
            $cartItem = UserCart::where('id', $request->cart_id)
                ->where('user_id', $request->user_id)
                ->first();

            // If the cart item does not exist, return an error
            if (!$cartItem) {
                return response()->json([
                    'status' => 'false',
                    'message' => 'Cart item not found',
                ], 404);
            }

            // Get the product_id from the existing cart item
            $productId = $cartItem->product_id;

            // If size is being updated, ensure the size exists for the product
            if ($request->filled('size')) {
                // Validate if the size exists for the current product
                $sizeExists = \DB::table('product_size_details')
                    ->where('product_id', $productId)
                    ->where('size', $request->size)
                    ->exists();

                if (!$sizeExists) {
                    return response()->json([
                        'status' => 'false',
                        'message' => 'Invalid size for the selected product',
                    ], 400);
                }

                // Update the size if it exists
                $cartItem->size = $request->size;
            }

            // Update the cart item quantity
            $cartItem->cart_qty = $request->qty;

            // Save the updated cart item
            $cartItem->save();

            // Update the addon if provided
            if ($request->filled('addon_id')) {
                // Remove the old addon if it exists
                CartAddon::where('cart_id', $cartItem->id)->delete();

                // Add the new addon to the cart
                CartAddon::create([
                    'cart_id' => $cartItem->id,
                    'add_on_id' => $request->addon_id,
                ]);
            }

            // Return the updated cart item details
            return response()->json([
                'status' => 'true',
                'message' => 'Cart updated successfully',
                'data' => $cartItem,
            ], 200);
        } catch (\Exception $e) {
            // Handle any errors during the process
            return response()->json([
                'status' => 'false',
                'message' => 'Failed to update the cart',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    public function deleteCart(Request $request)
    {
        // Validate the request inputs
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:user_login,id',
            'product_id' => 'required|integer|exists:products,id',
        ]);
        $user_id = $request->user_id;
        // Return validation errors if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => $validator->errors()->first(),
            ]);
        }

        try {
            // Find the cart items to delete based on user_id and product_id
            $cartItems = UserCart::where('user_id', $request->user_id)
                ->where('product_id', $request->product_id)
                ->where('size', $request->size)
                ->get();

            // If no cart items are found, return an error message
            if ($cartItems->isEmpty()) {
                return response()->json([
                    'status' => 'false',
                    'message' => 'Cart item(s) not found.',
                ]);
            }

            // Delete all matching cart items
            foreach ($cartItems as $cartItem) {
                $cartItem->delete();

                // Also delete associated addon from CartAddon table
                CartAddon::where('cart_id', $cartItem->id)->delete();
            }
            $remainingCartItems = UserCart::where('user_id', $user_id)->get();
            $formattedCart = $remainingCartItems->map(function ($cart) use ($user_id) {
                $product = $cart->product;
                $material = $cart->material;

                $vendor_id = $product->vendor_id;
                $vendor_details = VendorLogin::where('id', $vendor_id)->first();

                // ✅ Fetch Category & Subcategory using product's category ID
                $category = Category::where('id', optional($product)->category)->first();
                $subcategory = Subcategory::where('id', optional($product)->subcategory)->first();

                // ✅ Check if product is in user's favorites
                $is_favorite = UserFavourites::where('product_id', optional($product)->id)
                    ->where('user_id', $user_id)
                    ->exists(); // This returns true or false

                return [
                    'cart_id' => $cart->id,
                    'product_id' => optional($product)->id,
                    'product_name' => optional($product)->product_name,
                    'vendor_name' => $vendor_details->username,
                    'vendor_id' => "" . $vendor_details->id,
                    'vendor_image' => "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path,


                    'image' => "http://3.7.112.78/bespoke/public" . optional($product)->main_image,
                    'all_images' => optional($product)->images->map(function ($image) {
                        return "http://3.7.112.78/bespoke/public" . $image->image_url;
                    }),
                    'cart_qty' => $cart->cart_qty,
                    'size' => $cart->size,
                    'rating' => optional($product)->rating ?? 0,
                    'actual_price' => optional($product)->actual_price,
                    'offer_price' => optional($product)->offer_price,
                    'is_customizable' => optional($product)->is_customizable ? true : false,

                    'category' => optional($category)->name,
                    'sub_category' => optional($subcategory)->name,
                    'isWishlisted' => $is_favorite, // ✅ Added this to show if the product is in favorites
                    'material' => [
                        'material_id' => optional($material)->id,
                        'material_name' => optional($material)->material_name,
                        'material_price' => optional($material)->price,
                        'material_image' => "http://3.7.112.78/bespoke/public" . optional($material)->img_path
                    ],
                    'addons' => $cart->cartAddons->map(function ($addon) {
                        return [
                            'addon_id' => $addon->add_on_id,
                            'addon_name' => optional($addon->productAddon)->name,
                            'addon_amount' => optional($addon->productAddon)->amount
                        ];
                    })->filter()
                ];
            });

            // Return success response
            return response()->json([
                'status' => 'true',
                'message' => 'Product(s) removed from cart successfully.',
                'data' => $formattedCart

            ], 200);
        } catch (\Exception $e) {
            // Handle any errors during the process
            return response()->json([
                'status' => 'false',
                'message' => 'Failed to remove product from cart',
                'error' => $e->getMessage(),
            ]);
        }
    }
    public function viewCart(Request $request) {}
    public function getUserFavorites($user_id)
    {
        // Get all product IDs from UserFavourites for the given user
        $favoriteProducts = UserFavourites::where('user_id', $user_id)->where('action', '0')
            ->pluck('product_id');

        if ($favoriteProducts->isEmpty()) {
            return response()->json([
                'status' => "false",
                'message' => 'No favorite products found'
            ], 200);
        }

        // Fetch only the required fields with relationships
        $products = Product::whereIn('id', $favoriteProducts)
            ->with([
                'category:id,name',
                'subcategory:id,name',
                'vendor:id,shop_name,vendor_type'
            ])
            ->select('id', 'product_name', 'actual_price', 'offer_price', 'category', 'subcategory', 'vendor_id', 'main_image')
            ->get();


        $formattedProducts = $products->map(function ($product) use ($user_id) {  // ✅ Pass $user_id using use()

            $isInCart = UserCart::where('user_id', $user_id)
                ->where('product_id', $product->id)
                ->exists(); // ✅ Check if product is in cart

            $category = Category::where('id', $product->category)->value('name'); // ✅ Fetch category name
            $subcategory = Subcategory::where('id', $product->subcategory)->value('name'); // ✅ Fetch subcategory name

            return [
                'product_id' => $product->id,
                'image' => "http://3.7.112.78/bespoke/public" . $product->main_image,
                'product_name' => $product->product_name,
                'price' => $product->actual_price,
                'offer_price' => $product->offer_price,
                'category_name' => $category,  // ✅ Corrected
                'sub_category_name' => $subcategory,  // ✅ Corrected
                'vendor_name' => $product->vendor ? $product->vendor->shop_name : null,
                'vendor_type' => $product->vendor ? $product->vendor->vendor_type : null,
                'iscarted' => $isInCart,
            ];
        });

        return response()->json([
            'status' => "true",
            'message' => 'Favorite products found',
            'data' => $formattedProducts
        ], 200);
    }
    // public function getUserCart($user_id)
    // {
    //     // Fetch all cart items for the user with only active addons
    //     $cartItems = UserCart::where('user_id', $user_id)
    //         ->with([
    //             'material:id,material_name,price,img_path', // Get material name
    //             'product:id,product_name,main_image,rating,actual_price,offer_price,is_customizable,rating', // Get product details
    //             'cartAddons.productAddon:id,name,amount,action' // Get active add-on details
    //         ])
    //         ->select('id', 'product_id', 'material_id', 'cart_qty', 'size')
    //         ->get();

    //     if ($cartItems->isEmpty()) {
    //         return response()->json([
    //             'status' => "false",
    //             'message' => 'Cart is empty'
    //         ], 200);
    //     }

    //     // Format the cart data
    //     $formattedCart = $cartItems->map(function ($cart) {
    //         return [
    //             'cart_id' => $cart->id,
    //             'product_name' => optional($cart->product)->product_name,
    //             'image' => "http://3.7.112.78/bespoke/public" . optional($cart->product)->main_image,
    //             'cart_qty' => $cart->cart_qty,
    //             'size' => $cart->size,
    //             'material_name' => optional($cart->material)->material_name, // Get material name
    //             'addons' => $cart->cartAddons->map(function ($addon) {
    //                 return [
    //                     'addon_id' => $addon->add_on_id,
    //                     'addon_name' => optional($addon->productAddon)->name,
    //                     'addon_amount' => optional($addon->productAddon)->amount
    //                 ];
    //             })->filter() // Remove null values if no valid add-on is found
    //         ];
    //     });

    //     return response()->json([
    //         'status' => "true",
    //         'message' => 'Cart details retrieved',
    //         'data' => $formattedCart
    //     ], 200);
    // }


    public function getUserCart($user_id)
    {
        // Fetch all cart items for the user with only active addons
        $cartItems = UserCart::where('user_id', $user_id)
            ->with([
                'material:id,material_name,price,img_path', // Get material details
                'product' => function ($query) {
                    $query->select('id', 'product_name', 'main_image', 'rating', 'actual_price', 'offer_price', 'is_customizable', 'category', 'subcategory', 'vendor_id')
                        ->with([
                            'images:id,product_id,image_url', // ✅ Fetch all product images
                            'vendor:id,username,img_path'
                        ]);
                },
                'cartAddons.productAddon:id,name,amount,action' // Get active add-on details
            ])
            ->select('id', 'product_id', 'material_id', 'cart_qty', 'size')
            ->get();


        if ($cartItems->isEmpty()) {
            return response()->json([
                'status' => "false",
                'message' => 'Cart is empty'
            ], 200);
        }

        // Format the cart data
        $formattedCart = $cartItems->map(function ($cart) use ($user_id) {
            $product = $cart->product;
            $material = $cart->material;
            // $vendor = optional($product)->vendor;



            $vendor_id = $product->vendor_id;
            // ✅ Fetch Category & Subcategory using product's category ID
            $category = Category::where('id', optional($product)->category)->first();
            $subcategory = Subcategory::where('id', optional($product)->subcategory)->first();

            // ✅ Check if product is in user's favorites
            $is_favorite = UserFavourites::where('product_id', optional($product)->id)
                ->where('user_id', $user_id)
                ->exists(); // This returns true or false

            $vendor_details = VendorLogin::where('id', $vendor_id)->first();


            return [
                'cart_id' => $cart->id,
                'product_id' => optional($product)->id,
                'product_name' => optional($product)->product_name,
                'vendor_name' => $vendor_details->username,
                'vendor_id' => "" . $vendor_details->id,
                'vendor_image' => "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path,



                'image' => "http://3.7.112.78/bespoke/public" . optional($product)->main_image,
                'all_images' => optional($product)->images->map(function ($image) {
                    return "http://3.7.112.78/bespoke/public" . $image->image_url;
                }),
                'cart_qty' => $cart->cart_qty,
                'size' => $cart->size,
                'rating' => optional($product)->rating ?? 0,
                'actual_price' => optional($product)->actual_price,
                'offer_price' => optional($product)->offer_price,
                'is_customizable' => optional($product)->is_customizable ? true : false,

                'category' => optional($category)->name,
                'sub_category' => optional($subcategory)->name,
                'isWishlisted' => $is_favorite, // ✅ Added this to show if the product is in favorites
                'material' => [
                    'material_id' => optional($material)->id,
                    'material_name' => optional($material)->material_name,
                    'material_price' => optional($material)->price,
                    'material_image' => "http://3.7.112.78/bespoke/public" . optional($material)->img_path
                ],
                'addons' => $cart->cartAddons->map(function ($addon) {
                    return [
                        'addon_id' => $addon->add_on_id,
                        'addon_name' => optional($addon->productAddon)->name,
                        'addon_amount' => optional($addon->productAddon)->amount
                    ];
                })->filter()
            ];
        });

        return response()->json([
            'status' => "true",
            'message' => 'Cart details retrieved',
            'data' => $formattedCart
        ], 200);
    }
}
