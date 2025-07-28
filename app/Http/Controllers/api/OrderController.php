<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\Validator;

use App\Http\Controllers\Controller;
use App\Models\UserLogin;
use App\Models\ProductAddon;
use App\Models\Product;
use App\Models\OrderAddon;
use App\Models\SaleOrder;
use App\Models\ProductSize;
use App\Models\Material;
use App\Models\Commission;


use App\Models\Order;
use App\Models\Promocode;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;

class OrderController extends Controller
{


    public function order(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $userId = $request->input('user_id');
            $products = $request->input('product');
            $addressId = $request->input('address_id');
            $couponCode = $request->input('coupen_id');

            $user = UserLogin::where('id', $userId)->where('action', '0')->first();
            if (!$user) {
                throw new \Exception('Invalid user or action');
            }

            if (empty($products)) {
                throw new \Exception('No products selected');
            }

            $lastSale = SaleOrder::orderBy('sale_id', 'desc')->first();
            $lastSaleIdNumber = $lastSale ? (int) str_replace('sl-', '', $lastSale->sale_id) : 999;
            $saleId = 'sl-' . ($lastSaleIdNumber + 1);

            $totalPrice = 0;
            $totalAddonPrice = 0;
            $totalMaterialPrice = 0;

            foreach ($products as $product) {
                if (empty($product['product_id']) || empty($product['quantity'])) {
                    throw new \Exception('Invalid product data');
                }

                $validProduct = Product::where('id', $product['product_id'])->where('action', '0')->first();
                if (!$validProduct) {
                    throw new \Exception('Invalid product or product not active');
                }

                $vendorId = $validProduct->vendor_id;
                $productPrice = $validProduct->offer_price * $product['quantity'];
                $productAddonPrice = 0;
                $addonOrderId = uniqid('addon_');

                if (!empty($product['addon'])) {
                    foreach ($product['addon'] as $addonId) {
                        $validAddon = ProductAddon::where('product_id', $product['product_id'])
                            ->where('id', $addonId)
                            ->where('action', '0')
                            ->first();

                        if (!$validAddon) {
                            throw new \Exception('Invalid addon or addon not active for this product');
                        }

                        $addonPrice = $validAddon->amount;
                        $productAddonPrice += $addonPrice;

                        OrderAddon::create([
                            'sale_id' => $saleId,
                            'addon_id' => $addonId,
                            'action' => '1',
                            'order_addon_id' => $addonOrderId,
                        ]);
                    }
                }

                // Check for material and add its price
                $materialPrice = 0;
                if (!empty($product['material'])) {
                    $material = Material::where('id', $product['material'])->first();
                    if ($material) {
                        $materialPrice = $material->price;
                    } else {
                        throw new \Exception('Invalid material or material not found');
                    }
                }

                // Fetch the commission percentage (default to 0 if not found)
                $commissionPercentage = Commission::value('commission_percentage') ?? 0;

                // Calculate the base total amount (product + addon + material)
                $totalAmount = $productPrice + $productAddonPrice + $materialPrice;

                // Calculate commission amount
                $commissionAmount = ($totalAmount * $commissionPercentage) / 100;

                // Final total including commission
                $totalAmountWithCommission = $totalAmount + $commissionAmount;

                // Store the calculated values in sale_orders
                $saleOrder = SaleOrder::create([
                    'sale_id' => $saleId,
                    'product_id' => $product['product_id'],
                    'vendor_id' => $vendorId,
                    'size' => $product['size'] ?? null,
                    'quantity' => $product['quantity'],
                    'material_id' => $product['material'] ?? null, // Store material_id
                    'material_amount' => $materialPrice, // Store material price
                    'action' => '0',
                    'order_addon_id' => $addonOrderId,
                    'amount' => $productPrice, // Product price
                    'addon_amount' => $productAddonPrice, // Addon price
                    'commission_percentage' => $commissionPercentage, // Store the commission percentage
                    'total_amount' => $totalAmountWithCommission, // Total + commission amount
                ]);

                // Update seller_id using the generated id
                $saleOrder->update([
                    'seller_id' => $saleOrder->sale_id . '-' . $saleOrder->id,
                ]);

                $totalPrice += $productPrice;
                $totalAddonPrice += $productAddonPrice;
                $totalMaterialPrice += $materialPrice;
            }

            $payablePrice = $totalPrice + $totalAddonPrice + $totalMaterialPrice;
            $discountAmount = 0;
            $discountUsed = '0';

            if (!empty($couponCode)) {
                $coupon = Promocode::checkPromoCode($couponCode);

                if ($coupon) {
                    $currentDate = now()->format('Y-m-d');
                    if ($currentDate >= $coupon['from_date'] && $currentDate <= $coupon['expire_date']) {
                        if ($coupon['discount_type'] === '1') {
                            $discountAmount = ($payablePrice * $coupon['discount']) / 100;
                        } elseif ($coupon['discount_type'] === '0') {
                            $discountAmount = $coupon['discount'];
                        }

                        $payablePrice -= $discountAmount;
                        $payablePrice = max($payablePrice, 0);
                        $discountUsed = '1';
                    } else {
                        throw new \Exception('Coupon is expired');
                    }
                } else {
                    throw new \Exception('Invalid coupon code');
                }
            }

            $lastOrder = Order::orderBy('order_id', 'desc')->first();
            $lastOrderIdNumber = $lastOrder ? (int) str_replace('ORD', '', $lastOrder->order_id) : 999;
            $orderId = 'ORD' . ($lastOrderIdNumber + 1);

            $order = Order::create([
                'order_id' => $orderId,
                'sale_order_id' => $saleId,
                'price' => $totalPrice,
                'payable_price' => $payablePrice,
                'addon_price' => $totalAddonPrice,
                'material_amount' => $totalMaterialPrice, // Save the total material price
                'total_amount' => $totalPrice + $totalAddonPrice + $totalMaterialPrice, // Final total amount after applying discount
                'user_id' => $userId,
                'address_id' => $addressId,
                'coupen_id' => $couponCode,
                'discount_used' => $discountUsed,
                'discount_amt' => $discountAmount,
            ]);

            return response()->json([
                'status' => 'true',
                'message' => 'Sale, addons, and order stored successfully',
                'order' => $order,
            ], 200);
        }, 5);
    }




    public function showOrderDetails(Request $request)
    {
        // Get input values from the request
        $orderId = $request->input('order_id');
        $status = $request->input('status');
        // dd('hello');
        // Build the query
        $query = Order::with([
            'user_login' => function ($query) {
                $query->select('id', 'username', 'email', 'mobile'); // Fetch user details
            },
            'saleOrders' => function ($query) {
                $query->with([
                    'product' => function ($query) {
                        $query->select('id', 'product_name', 'offer_price', 'main_image');
                    },
                    'addons' => function ($query) {
                        $query->with([
                            'productAddon' => function ($query) {
                                $query->select('id', 'name', 'amount')->with('addonImages');
                            }
                        ]);
                    },
                ]);
            },
        ]);

        // Apply filters based on request
        if ($orderId) {
            $query->where('order_id', $orderId);
        } elseif ($status !== null) {
            $query->where('order_status', $status);
        }

        // Fetch the order(s)
        $orders = $query->get();

        // Check if any order exists
        if ($orders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No orders found',
            ], 404);
        }

        // Process orders and build response
        $response = $orders->map(function ($order) {
            return [
                'order_id' => $order->order_id,
                'price' => $order->price,
                'payable_price' => $order->payable_price,
                'addon_price' => $order->addon_price,
                'user_id' => $order->user_id,
                'address_id' => $order->address_id,
                'transaction_id' => $order->transaction_id,
                'coupen_id' => $order->coupen_id,
                'discount_used' => $order->discount_used,
                'discount_amt' => $order->discount_amt,
                'order_status' => $order->order_status,
                'user' => [
                    'username' => $order->user_login->username ?? null,
                    'email' => $order->user_login->email ?? null,
                    'mobile' => $order->user_login->mobile ?? null,
                ],
                'sale_orders' => $order->saleOrders->map(function ($saleOrder) {
                    return [
                        'product_id' => $saleOrder->product->id ?? null,
                        'product_name' => $saleOrder->product->product_name ?? null,
                        'product_price' => $saleOrder->product->offer_price ?? null,
                        'quantity' => $saleOrder->quantity ?? null, // Fixed quantity field
                        'product_image' => $saleOrder->product->main_image ?? null,
                        'addons' => $saleOrder->addons->map(function ($addon) {
                            return [
                                'addon_name' => $addon->productAddon->name ?? null,
                                'addon_price' => $addon->productAddon->amount ?? null,
                                'addon_image' => $addon->productAddon->addonImages->first()?->images ?? null,
                            ];
                        }),
                    ];
                }),
            ];
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Order details retrieved successfully',
            'orders' => $response,
        ], 200);
    }


    public function getOrders(Request $request)
    {
        $vendorId = $request->input('vendor_id');

        if (empty($vendorId)) {
            return response()->json([
                'status' => 'false',
                'message' => 'Vendor ID is required'
            ], 400);
        }

        // Using Eloquent models instead of DB::table for eager loading
        $orders = Order::whereHas('saleOrders', function ($query) use ($vendorId) {
            $query->where('vendor_id', $vendorId);
        })
            ->with('saleOrders.product', 'saleOrders.addons') // eager loading related data
            ->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No orders found for the given vendor'
            ], 404);
        }

        return response()->json([
            'status' => 'true',
            'message' => 'Vendor orders retrieved successfully',
            'orders' => $orders
        ], 200);
    }

    public function getVendorOrders(Request $request)
    {
        $vendorId = $request->input('vendor_id');
        $status = $request->input('status');

        if (empty($vendorId)) {
            return response()->json([
                'status' => 'false',
                'message' => 'Vendor ID is required'
            ], 400);
        }

        // Base URL for images
        $baseUrl = "http://3.7.112.78/bespoke/public/";

        // Fetch sale orders with related product and addons
        $query = SaleOrder::where('vendor_id', $vendorId)
            ->with([
                'product:id,product_id,vendor_id,product_name,main_image,actual_price,offer_price,gender,is_customizable,description,rating',
                'addons.addonDetails:id,product_id,name',
                'addons.addonDetails.addonImages:id,addon_id,images'
            ]);

        // Apply filters based on request
        if ($status !== null) {
            $query->where('order_status', $status);
        }

        // Fetch filtered results
        $saleOrders = $query->get();

        if ($saleOrders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No sale orders found for the given vendor'
            ], 404);
        }

        // Format response with full image URLs
        $formattedSaleOrders = $saleOrders->map(function ($order) use ($baseUrl) {
            return [
                'id' => $order->id,
                'sale_id' => $order->sale_id,
                'product_id' => $order->product_id,
                'size' => $order->size,
                'quantity' => $order->quantity,
                'order_status' => $order->order_status,
                'cancle_remark' => $order->cancle_remark,
                'product' => [
                    'id' => $order->product->id ?? null,
                    'product_id' => $order->product->product_id ?? null,
                    'vendor_id' => $order->product->vendor_id ?? null,
                    'product_name' => $order->product->product_name ?? null,
                    'main_image' => $order->product->main_image ? $baseUrl . ltrim($order->product->main_image, '/') : null, // Add base URL to main image
                    'actual_price' => $order->product->actual_price ?? null,
                    'offer_price' => $order->product->offer_price ?? null,
                    'gender' => $order->product->gender ?? null,
                    'is_customizable' => $order->product->is_customizable ?? null,
                    'description' => $order->product->description ?? null,
                    'rating' => $order->product->rating ?? null,
                ],
                'addons' => $order->addons->map(function ($addon) use ($baseUrl) {
                    return [
                        'id' => $addon->id,
                        'addon_id' => $addon->addon_id,
                        'addon_details' => [
                            'id' => $addon->addonDetails->id ?? null,
                            'name' => $addon->addonDetails->name ?? null,
                            'addon_images' => $addon->addonDetails->addonImages->map(function ($image) use ($baseUrl) {
                                return [
                                    'id' => $image->id,
                                    'images' => $image->images ? $baseUrl . ltrim($image->images, '/') : null // Ensure proper URL formatting
                                ];
                            })
                        ]
                    ];
                })
            ];
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Vendor sale orders retrieved successfully',
            'sale_orders' => $formattedSaleOrders
        ], 200);
    }

    public function updateOrderStatus(Request $request)
    {
        // Define the validation rules
        $validator = Validator::make($request->all(), [
            'id' => 'required|exists:sale_order,id', // Check if the sale order ID exists
            'order_status' => 'required|in:0,1,3,4,5', // Enum status validation
        ]);

        // If validation fails, return the error messages
        if ($validator->fails()) {
            return response()->json([
                'status' => 'false',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Find the sale order by ID
        $saleOrder = SaleOrder::find($request->id);

        // Update the order status
        $saleOrder->order_status = $request->order_status;

        // If the order is cancelled (status = 5), allow setting the decline_remark
        if ($request->order_status == 4) {
            // Set the decline remark if the status is 'cancelled'
            $saleOrder->cancel_remark = $request->input('cancel_remark', null); // Default to null if no remark is provided
        }

        // Save the updated sale order
        $saleOrder->save();

        // Return a success response with updated order data
        return response()->json([
            'status' => 'true',
            'message' => 'Order status updated successfully',
            'sale_order' => $saleOrder
        ], 200);
    }


    public function showSaleOrderDetails(Request $request)
    {
        // Get the sale_order_id from the request
        $saleOrderId = $request->input('sale_order_id');

        // Fetch the sale order with related data
        $saleOrder = SaleOrder::where('id', $saleOrderId)
            ->with([
                'product' => function ($query) {
                    $query->select('id', 'vendor_id', 'product_name', 'offer_price', 'main_image')
                        ->with('vendor:id,shop_name'); // Fetch vendor details
                },
                'addons' => function ($query) {
                    $query->with([
                        'productAddon' => function ($query) {
                            $query->select('id', 'name', 'amount')->with('addonImages');
                        }
                    ]);
                },
            ])
            ->first();

        // Check if the sale order exists
        if (!$saleOrder) {
            return response()->json([
                'status' => 'false',
                'message' => 'Sale order not found',
            ], 404);
        }

        // Build the response
        $response = [
            'sale_order_id' => $saleOrder->id,
            'product_name' => $saleOrder->product->product_name ?? null,
            'vendor_name' => $saleOrder->product->vendor->shop_name ?? 'Unknown Vendor',
            'product_price' => $saleOrder->product->offer_price ?? null,
            'quantity' => $saleOrder->quantity ?? 0,
            'total_amount' => ($saleOrder->quantity * $saleOrder->product->offer_price) ?? 0,
            'amount' => $saleOrder->amount ?? 0,
            'addon_amount' => $saleOrder->addon_amount ?? 0,
            'product_image' =>  'http://3.7.112.78/bespoke/public/' . $saleOrder->product->main_image ?? null,
            'addons' => $saleOrder->addons->map(function ($addon) {
                return [
                    'addon_name' => $addon->productAddon->name ?? null,
                    'addon_price' => $addon->productAddon->amount ?? null,
                    // Concatenate the base URL with the addon image path
                    'addon_image' => $addon->productAddon->addonImages->first()
                        ? 'http://3.7.112.78/bespoke/public/' . $addon->productAddon->addonImages->first()->images
                        : null, // If no image, set it as null
                ];
            }),
        ];

        return response()->json([
            'status' => 'true',
            'message' => 'Sale order details retrieved successfully',
            'sale_order' => $response,
        ], 200);
    }
    public function getOrderDetail(Request $request)
    {
        // dd($request);
        $id = $request->id;

        if (empty($id)) {
            return response()->json([
                'status' => 'false',
                'message' => 'Vendor ID is required'
            ], 400);
        }

        // Base URL for images
        $baseUrl = "http://3.7.112.78/bespoke/public";

        // Fetch sale orders with related product and addons
        $saleOrders = SaleOrder::where('sale_order.id', $id)
            ->with([
                'product:id,product_id,vendor_id,product_name,main_image,actual_price,offer_price,gender,is_customizable,description,rating',
                'addons.addonDetails:id,product_id,name',
                'addons.addonDetails.addonImages:id,addon_id,images',
            ])
            ->leftJoin('material', 'material.id', '=', 'sale_order.material_id') // Corrected syntax
            ->select('sale_order.*', 'material.*') // Ensure you're selecting material data
            ->get();


        if ($saleOrders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No sale orders found for the given id'
            ], 404);
        }

        // Format response with full image URLs
        // Format response with full image URLs
        $formattedSaleOrders = $saleOrders->map(function ($order) use ($baseUrl) {
            return [
                'id' => $order->id,
                'sale_id' => $order->sale_id,
                'product_id' => $order->product_id,
                'size' => $order->size,
                'quantity' => $order->quantity,
                'order_status' => $order->order_status,
                'cancle_remark' => $order->cancle_remark,
                'product' => [
                    'id' => $order->product->id,
                    'product_id' => $order->product->product_id,
                    'vendor_id' => $order->product->vendor_id,
                    'product_name' => $order->product->product_name,
                    'main_image' => $baseUrl . $order->product->main_image, // Add base URL to main image
                    'actual_price' => $order->product->actual_price,
                    'offer_price' => $order->product->offer_price,
                    'gender' => $order->product->gender,
                    'is_customizable' => $order->product->is_customizable,
                    'description' => $order->product->description,
                    'rating' => $order->product->rating,
                ],
                'addons' => $order->addons->map(function ($addon) use ($baseUrl) {
                    return [
                        'id' => $addon->id,
                        'addon_id' => $addon->addon_id,
                        'addon_details' => [
                            'id' => $addon->addonDetails->id,
                            'name' => $addon->addonDetails->name,
                            'addon_images' => $addon->addonDetails->addonImages->map(function ($image) use ($baseUrl) {
                                return [
                                    'id' => $image->id,
                                    'images' => $baseUrl . $image->images // Add base URL to addon images
                                ];
                            })
                        ]
                    ];
                }),
                'material' => $order->material ? [ // Check if material exists
                    'id' => $order->material->id,
                    'material_name' => $order->material->material_name,
                    'price' => $order->material->price,
                    'img_path' => $baseUrl . $order->material->img_path
                ] : null
            ];
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Vendor sale orders retrieved successfully',
            'sale_orders' => $formattedSaleOrders
        ], 200);
    }

    public function getUserOrders(Request $request)
    {
        $user_id = $request->input('user_id');
        $status = $request->input('status');
    
        if (empty($user_id)) {
            return response()->json([
                'status' => 'false',
                'message' => 'User ID is required'
            ], 400);
        }
    
        // Base URL for images
        $baseUrl = "http://3.7.112.78/bespoke/public/";
    
        // Fetch orders based on user_id with related products and addons
        $query = Order::where('user_id', $user_id)
            ->with([
                'saleOrders.product:id,product_id,vendor_id,product_name,main_image,actual_price,offer_price,gender,is_customizable,description,rating',
                'saleOrders.addons.addonDetails:id,product_id,name',
                'saleOrders.addons.addonDetails.addonImages:id,addon_id,images'
            ]);
    
        // Apply filters based on request
        if ($status !== null) {
            $query->where('order_status', $status);
        }
    
        // Fetch filtered results
        $orders = $query->get();
    
        if ($orders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No orders found for the given user'
            ], 404);
        }
    
        // Format response with full image URLs
        $formattedOrders = $orders->map(function ($order) use ($baseUrl) {
            return [
                'id' => $order->id,
                'order_id' => $order->order_id,
               'order_date' => $order->created_at->format('Y-m-d'),
                'total_amount' => $order->total_amount,
                'payable_price' => $order->payable_price,
                'order_status' => $order->order_status,
                'sale_orders' => $order->saleOrders->map(function ($saleOrder) use ($baseUrl) {
                    return [
                        'id' => $saleOrder->id,
                        'sale_id' => $saleOrder->sale_id,
                        'product_id' => $saleOrder->product_id,
                        'size' => $saleOrder->size,
                        'quantity' => $saleOrder->quantity,
                        'product' => [
                            'id' => $saleOrder->product->id ?? null,
                            'product_id' => $saleOrder->product->product_id ?? null,
                            'vendor_id' => $saleOrder->product->vendor_id ?? null,
                            'product_name' => $saleOrder->product->product_name ?? null,
                            'main_image' => $saleOrder->product->main_image ? $baseUrl . ltrim($saleOrder->product->main_image, '/') : null,
                            'actual_price' => $saleOrder->product->actual_price ?? null,
                            'offer_price' => $saleOrder->product->offer_price ?? null,
                            'gender' => $saleOrder->product->gender ?? null,
                            'is_customizable' => $saleOrder->product->is_customizable ?? null,
                            'description' => $saleOrder->product->description ?? null,
                            'rating' => $saleOrder->product->rating ?? null,
                        ],
                        'addons' => $saleOrder->addons->map(function ($addon) use ($baseUrl) {
                            return [
                                'id' => $addon->id,
                                'addon_id' => $addon->addon_id,
                                'addon_details' => [
                                    'id' => $addon->addonDetails->id ?? null,
                                    'name' => $addon->addonDetails->name ?? null,
                                    'addon_images' => $addon->addonDetails->addonImages->map(function ($image) use ($baseUrl) {
                                        return [
                                            'id' => $image->id,
                                            'images' => $image->images ? $baseUrl . ltrim($image->images, '/') : null
                                        ];
                                    })
                                ]
                            ];
                        })
                    ];
                })
            ];
        });
    
        return response()->json([
            'status' => 'true',
            'message' => 'User orders retrieved successfully',
            'orders' => $formattedOrders
        ], 200);
    }
    
}
