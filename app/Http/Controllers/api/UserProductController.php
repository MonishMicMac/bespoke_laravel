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
use App\Models\ProductPrice;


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
    // 1. Validate: We primarily need user_id, price_id, and qty
    $validator = Validator::make($request->all(), [
        'user_id'  => 'required|integer|exists:user_login,id',
        'price_id' => 'required|integer|exists:product_prices,id', // The Master Key
        'qty'      => 'required|integer|min:1',
        'addon_id' => 'nullable|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'false',
            'message' => $validator->errors()->first(),
        ], 422);
    }

    DB::beginTransaction();

    try {
        // 1. Fetch Price & Product Details to get Vendor ID
        $priceDetails = ProductPrice::with('product')->find($request->price_id);
        
        if (!$priceDetails || !$priceDetails->product) {
            return response()->json(['status' => 'false', 'message' => 'Invalid Product/Price ID'], 404);
        }

        // 2. Check/Update Cart Item
        $cartItem = UserCart::where('user_id', $request->user_id)
            ->where('price_id', $request->price_id)
            ->first();


         
        if ($cartItem) {
            $cartItem->cart_qty = $request->qty;
            $cartItem->save();
        } else {
            $cartItem = UserCart::create([
                'user_id'   => $request->user_id,
                'price_id'  => $request->price_id,
                'vendor_id' => $priceDetails->product->vendor_id, // ✅ STORE VENDOR ID
                'cart_qty'  => $request->qty,
                'action'    => '0',
                'c_date'    => now(),
            ]);
        }

        // 3. Handle Addons
        if ($request->filled('addon_id')) {
            CartAddon::where('cart_id', $cartItem->id)->delete();
            $addonIds = explode(',', $request->addon_id);
            foreach ($addonIds as $addonId) {
                CartAddon::create([
                    'cart_id'   => $cartItem->id,
                    'add_on_id' => $addonId,
                    'action'    => '0'
                ]);
            }
        }

        DB::commit();

        // ---------------------------------------------------------
        // 4. Generate Response
        // ---------------------------------------------------------
        $user_id = $request->user_id;

        $cartItems = UserCart::where('user_id', $user_id)
            ->with([
                'priceRelation.product.images', 
                // ✅ UPDATE: Eager load the MasterMaterial so the name is available
                'priceRelation.material.masterMaterial', 
                'cartAddons.productAddon'
            ])
            ->get();

        $formattedCart = $cartItems->map(function ($cart) use ($user_id) {
            
            $priceData = $cart->priceRelation;
            if (!$priceData) return null; 

            $product  = $priceData->product;
            $material = $priceData->material; // This is the ProductMaterial model

            $vendor_details = VendorLogin::find($product->vendor_id);
            $category       = Category::find($product->category);
            $subcategory    = Subcategory::find($product->subcategory);
            
            $is_favorite = UserFavourites::where('product_id', $product->id)
                ->where('user_id', $user_id)
                ->exists();

            return [
                'cart_id'       => $cart->id,
                'price_id'      => $cart->price_id,
                
                'product_id'    => $product->id,
                'product_name'  => $product->product_name,
                'image'         => "http://3.7.112.78/bespoke/public" . $product->main_image,
                
                'vendor_name'   => optional($vendor_details)->username,
                'vendor_id'     => (string) optional($vendor_details)->id,
                'vendor_image'  => optional($vendor_details)->img_path ? "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path : null,

                'cart_qty'      => $cart->cart_qty,
                'size'          => $priceData->size, 
                
                'actual_price'  => $priceData->actual_price,
                'offer_price'   => $priceData->discount_price,

                'rating'        => $product->rating ?? 0,
                'is_customizable' => (bool) $product->is_customizable,
                'category'      => optional($category)->name,
                'sub_category'  => optional($subcategory)->name,
                'isWishlisted'  => $is_favorite,

                // ✅ FIXED MATERIAL SECTION
                'material' => [
                    'material_id'    => optional($material)->id,
                    
                    // We use 'materail_name' here because that is how it is spelled in your ProductMaterial model's accessor
                    'material_name'  => optional($material)->materail_name, 
                    
                    'material_price' => optional($material)->one_meter_price,
                    'material_image' => optional($material)->img_path ? "http://3.7.112.78/bespoke/public" . $material->img_path : null
                ],

                'addons' => $cart->cartAddons->map(function ($addon) {
                    return [
                        'addon_id'     => $addon->add_on_id,
                        'addon_name'   => optional($addon->productAddon)->name,
                        'addon_amount' => optional($addon->productAddon)->amount
                    ];
                })->filter()
            ];
        })->filter()->values();

        return response()->json([
            'status'  => 'true',
            'message' => 'Product added to cart successfully',
            'data'    => $formattedCart,
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'status'  => 'false',
            'message' => 'Failed to add product to cart',
            'error'   => $e->getMessage(),
        ], 500);
    }
}


public function editCart(Request $request)
{
    // 1. Validate inputs
    $validator = Validator::make($request->all(), [
        'user_id'   => 'required|integer|exists:user_login,id',
        'cart_id'   => 'required|integer|exists:user_cart_items,id',
        'price_id'  => 'required|integer|exists:product_prices,id', // ✅ Directly changing Price ID
        'qty'       => 'required|integer|min:1',
        'addon_id'  => 'nullable|string', // "1,2,3" format
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'false',
            'message' => $validator->errors()->first(),
        ], 422);
    }

    DB::beginTransaction();

    try {
        // 2. Find the existing cart item
        // ✅ UPDATE: Added 'with('priceRelation')' to get current Product ID
        $cartItem = UserCart::with('priceRelation')->where('id', $request->cart_id)
            ->where('user_id', $request->user_id)
            ->first();

        if (!$cartItem) {
            return response()->json(['status' => 'false', 'message' => 'Cart item not found'], 404);
        }

        // ---------------------------------------------------
        // 3. Handle Price ID Change (Merge Check)
        // ---------------------------------------------------
        if ($cartItem->price_id != $request->price_id) {
            
            // ✅ NEW VALIDATION: Check if New Price ID belongs to the SAME Product
            $newPriceVariant = ProductPrice::find($request->price_id);

            if (!$newPriceVariant) {
                return response()->json(['status' => 'false', 'message' => 'Invalid Price ID selected'], 400);
            }

            // Compare Old Product ID vs New Product ID
            if ($cartItem->priceRelation->product_id != $newPriceVariant->product_id) {
                return response()->json([
                    'status' => 'false', 
                    'message' => 'Invalid selection. You cannot change the product, only the variant (size/material).'
                ], 400);
            }
            
            // Check if the NEW price_id already exists in the cart (excluding current item)
            $existingDuplicate = UserCart::where('user_id', $request->user_id)
                ->where('price_id', $request->price_id)
                ->where('id', '!=', $cartItem->id)
                ->first();

            if ($existingDuplicate) {
                // MERGE: The user is switching to a variant they already have in the cart.
                // Update the duplicate's quantity and delete the current row.
                $existingDuplicate->cart_qty += $request->qty;
                $existingDuplicate->save();
                
                // We perform the addon update on the *duplicate* (the surviving item)
                $cartItem->delete(); 
                $cartItem = $existingDuplicate; // Switch reference to the surviving item
            } else {
                // NO DUPLICATE: Just update the price_id
                $cartItem->price_id = $request->price_id;
                
                // Safety update for vendor_id (using the already fetched variable)
                if ($newPriceVariant->product) {
                    $cartItem->vendor_id = $newPriceVariant->product->vendor_id;
                }
            }
        }

        // ---------------------------------------------------
        // 4. Update Quantity & Save
        // ---------------------------------------------------
        // Note: If we merged, $cartItem is now the 'existingDuplicate' with updated qty
        // If we didn't merge, it's the original item with updated price_id.
        // In case of merge, we already added qty above, but if we want to *force* the new qty from input:
        // $cartItem->cart_qty = $request->qty; 
        // However, standard merge adds. If you want to REPLACE qty, use:
        $cartItem->cart_qty = $request->qty; 
        $cartItem->save();

        // ---------------------------------------------------
        // 5. Handle Addons
        // ---------------------------------------------------
        if ($request->has('addon_id')) { 
            // Clear old addons for this item
            CartAddon::where('cart_id', $cartItem->id)->delete();

            if ($request->filled('addon_id')) {
                $addonIds = explode(',', $request->addon_id);
                foreach ($addonIds as $addonId) {
                    CartAddon::create([
                        'cart_id'   => $cartItem->id,
                        'add_on_id' => $addonId,
                        'action'    => '0'
                    ]);
                }
            }
        }

        DB::commit();

        // ---------------------------------------------------------
        // 6. Generate Response (Full Cart List - Same as addcart)
        // ---------------------------------------------------------
        $user_id = $request->user_id;

        $cartItems = UserCart::where('user_id', $user_id)
            ->with([
                'priceRelation.product.images', 
                'priceRelation.material.masterMaterial', 
                'cartAddons.productAddon'
            ])
            ->get();

        $formattedCart = $cartItems->map(function ($cart) use ($user_id) {
            
            $priceData = $cart->priceRelation;
            if (!$priceData) return null; 

            $product  = $priceData->product;
            $material = $priceData->material; 

            $vendor_details = VendorLogin::find($product->vendor_id);
            $category       = Category::find($product->category);
            $subcategory    = Subcategory::find($product->subcategory);
            
            $is_favorite = UserFavourites::where('product_id', $product->id)
                ->where('user_id', $user_id)
                ->exists();

            return [
                'cart_id'       => $cart->id,
                'price_id'      => $cart->price_id,
                
                'product_id'    => $product->id,
                'product_name'  => $product->product_name,
                'image'         => "http://3.7.112.78/bespoke/public" . $product->main_image,
                
                'vendor_name'   => optional($vendor_details)->username,
                'vendor_id'     => (string) optional($vendor_details)->id,
                'vendor_image'  => optional($vendor_details)->img_path ? "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path : null,

                'cart_qty'      => $cart->cart_qty,
                'size'          => $priceData->size, 
                
                'actual_price'  => $priceData->actual_price,
                'offer_price'   => $priceData->discount_price,

                'rating'        => $product->rating ?? 0,
                'is_customizable' => (bool) $product->is_customizable,
                'category'      => optional($category)->name,
                'sub_category'  => optional($subcategory)->name,
                'isWishlisted'  => $is_favorite,

                'material' => [
                    'material_id'    => optional($material)->id,
                    'material_name'  => optional($material)->materail_name, // Accessor spelling
                    'material_price' => optional($material)->one_meter_price,
                    'material_image' => optional($material)->img_path ? "http://3.7.112.78/bespoke/public" . $material->img_path : null
                ],

                'addons' => $cart->cartAddons->map(function ($addon) {
                    return [
                        'addon_id'     => $addon->add_on_id,
                        'addon_name'   => optional($addon->productAddon)->name,
                        'addon_amount' => optional($addon->productAddon)->amount
                    ];
                })->filter()
            ];
        })->filter()->values();

        return response()->json([
            'status'  => 'true',
            'message' => 'Cart updated successfully',
            'data'    => $formattedCart,
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'status'  => 'false',
            'message' => 'Failed to update cart',
            'error'   => $e->getMessage(),
        ], 500);
    }
}


   public function deleteCart(Request $request)
    {
        // 1. Validate
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:user_login,id',
            'cart_id' => 'required|integer|exists:user_cart_items,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'false',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            // 2. Find the Cart Item
            $cartItem = UserCart::where('id', $request->cart_id)
                ->where('user_id', $request->user_id)
                ->first();

            if (!$cartItem) {
                return response()->json([
                    'status'  => 'false', 
                    'message' => 'Cart item not found'
                ], 404);
            }

            // 3. Soft Delete (Set Action to '1')
            $cartItem->action = '1';
            $cartItem->save();

            // 4. Return Success
            return response()->json([
                'status'  => 'true',
                'message' => 'Cart item removed successfully',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'false',
                'message' => 'Failed to remove cart item',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    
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
        // 1. Fetch Cart Items with Nested Relations via Price ID
        $cartItems = UserCart::where('user_id', $user_id)
            ->where('action', '!=', '1') // Exclude deleted items
            ->with([
                'priceRelation.product.images', 
                'priceRelation.material.masterMaterial', // ✅ Fetch MasterMaterial for name
                'cartAddons.productAddon'
            ])
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'status'  => "false",
                'message' => 'Cart is empty'
            ], 200);
        }

        // 2. Format the Data
        $formattedCart = $cartItems->map(function ($cart) use ($user_id) {
            
            // ✅ Traverse Relationships
            $priceData = $cart->priceRelation;
            
            // Safety check: If the price variant was deleted by admin, skip this item
            if (!$priceData) return null;

            $product  = $priceData->product;
            $material = $priceData->material;

            // Fetch Helper Data
            $vendor_details = VendorLogin::find($product->vendor_id);
            $category       = Category::find($product->category);
            $subcategory    = Subcategory::find($product->subcategory);

            // Check Wishlist Status
            $is_favorite = UserFavourites::where('product_id', $product->id)
                ->where('user_id', $user_id)
                ->exists();

            return [
                'cart_id'       => $cart->id,
                'price_id'      => $cart->price_id, // ✅ Include Price ID for Edit/Delete
                
                'product_id'    => $product->id,
                'product_name'  => $product->product_name,
                'image'         => "http://3.7.112.78/bespoke/public" . $product->main_image,
                
                'vendor_name'   => optional($vendor_details)->username,
                'vendor_id'     => (string) optional($vendor_details)->id,
                'vendor_image'  => optional($vendor_details)->img_path ? "http://3.7.112.78/bespoke/public/" . $vendor_details->img_path : null,

                'all_images'    => $product->images->map(function ($image) {
                    return "http://3.7.112.78/bespoke/public" . $image->image_url;
                }),

                'cart_qty'      => $cart->cart_qty,
                'size'          => $priceData->size, // ✅ Size comes from Price Table
                
                'rating'        => $product->rating ?? 0,
                'actual_price'  => $priceData->actual_price,   // ✅ Price comes from Price Table
                'offer_price'   => $priceData->discount_price, // ✅ Offer comes from Price Table
                
                // ✅ ADDED: Stock Status Check
                'is_out_of_stock' => ($priceData->is_out_stock == '1' || $priceData->qty <= 0) ? true : false,

                'is_customizable' => (bool) $product->is_customizable,
                
                'category'      => optional($category)->name,
                'sub_category'  => optional($subcategory)->name,
                'isWishlisted'  => $is_favorite,

                'material' => [
                    'material_id'    => optional($material)->id,
                    // Using 'materail_name' accessor from your ProductMaterial model
                    'material_name'  => optional($material)->materail_name, 
                    'material_price' => optional($material)->one_meter_price,
                    'material_image' => optional($material)->img_path ? "http://3.7.112.78/bespoke/public" . $material->img_path : null
                ],

                'addons' => $cart->cartAddons->map(function ($addon) {
                    return [
                        'addon_id'     => $addon->add_on_id,
                        'addon_name'   => optional($addon->productAddon)->name,
                        'addon_amount' => optional($addon->productAddon)->amount
                    ];
                })->filter()
            ];
        })->filter()->values(); // Remove nulls and reset keys

        return response()->json([
            'status'  => "true",
            'message' => 'Cart details retrieved',
            'data'    => $formattedCart
        ], 200);
    }

    
}
