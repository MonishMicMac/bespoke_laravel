<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\VendorLogin;
use App\Models\Commission;
use App\Models\Order;
use App\Models\SaleOrder;
use Illuminate\Support\Facades\Validator;

use Illuminate\Http\Request;

class OrderController extends Controller
{

    public function viewOrder(Request $request)
    {

        return view('orders.index');
    }

    // public function getOrders(Request $request)
    // {
    //     $from_date = date('Y-m-d', strtotime($request->from_date));
    //     $expire_date = date('Y-m-d', strtotime($request->expire_date));

    //     $orders = Order::with('product')
    //         ->whereHas('product', function ($query) use ($request) {
    //             $query->where('category', $request->category)
    //                   ->where('subcategory', $request->subcategory);
    //         })
    //         ->whereBetween('created_at', [$from_date, $expire_date])
    //         ->get();

    //         dd($orders);
    //     return response()->json([
    //         'status' => 'true',
    //         'orders' => $orders,
    //     ]);
    // }


    //     public function getOrders(Request $request)
    // {
    //     // Fetch input parameters
    //     $categoryId = $request->input('category_id');
    //     $subCategoryId = $request->input('sub_category_id');
    //     $fromDate = $request->input('from_date');
    //     $expireDate = $request->input('expire_date');

    //     // Base URL for image path
    //     $baseUrl = "http://3.7.112.78/bespoke/public/";

    //     // Fetch sale orders based on the filters provided
    //     $saleOrders = SaleOrder::whereHas('product', function ($query) use ($categoryId, $subCategoryId) {
    //         if (!empty($categoryId)) {
    //             $query->where('category', $categoryId);  // Filter by category
    //         }
    //         if (!empty($subCategoryId)) {
    //             $query->where('subcategory', $subCategoryId);  // Filter by subcategory
    //         }
    //     })
    //     ->when(!empty($fromDate) && !empty($expireDate), function ($query) use ($fromDate, $expireDate) {
    //         // Filter orders based on date range (from_date to expire_date)
    //         $query->whereBetween('created_at', [$fromDate, $expireDate]);
    //     })
    //     ->with([
    //         'product:id,product_id,vendor_id,product_name,main_image,actual_price,offer_price,gender,is_customizable,description,rating,category,subcategory',
    //         'addons.addonDetails:id,product_id,name',
    //         'addons.addonDetails.addonImages:id,addon_id,images'
    //     ])
    //     ->get();

    //     // If no sale orders found, return an error response
    //     if ($saleOrders->isEmpty()) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'No sale orders found for the given criteria'
    //         ], 404);
    //     }

    //     // Format the sale orders data with the correct structure
    //     $formattedSaleOrders = $saleOrders->map(function ($order) use ($baseUrl) {
    //         return [
    //             'id' => $order->id,
    //             'sale_id' => $order->sale_id,
    //             'product_id' => $order->product_id,
    //             'size' => $order->size,
    //             'quantity' => $order->quantity,
    //             'order_status' => $order->order_status,
    //             'cancle_remark' => $order->cancle_remark,
    //             'product' => [
    //                 'id' => optional($order->product)->id,
    //                 'product_id' => optional($order->product)->product_id,
    //                 'vendor_id' => optional($order->product)->vendor_id,
    //                 'product_name' => optional($order->product)->product_name,
    //                 'main_image' => optional($order->product)->main_image ? $baseUrl . optional($order->product)->main_image : null,
    //                 'actual_price' => optional($order->product)->actual_price,
    //                 'offer_price' => optional($order->product)->offer_price,
    //                 'gender' => optional($order->product)->gender,
    //                 'is_customizable' => optional($order->product)->is_customizable,
    //                 'description' => optional($order->product)->description,
    //                 'rating' => optional($order->product)->rating,
    //                 'category' => optional($order->product)->category,
    //                 'subcategory' => optional($order->product)->subcategory,
    //             ],
    //             'addons' => $order->addons->map(function ($addon) use ($baseUrl) {
    //                 return [
    //                     'id' => $addon->id,
    //                     'addon_id' => $addon->addon_id,
    //                     'addon_details' => [
    //                         'id' => optional($addon->addonDetails)->id,
    //                         'name' => optional($addon->addonDetails)->name,
    //                         'addon_images' => optional($addon->addonDetails)->addonImages->map(function ($image) use ($baseUrl) {
    //                             return [
    //                                 'id' => $image->id,
    //                                 'images' => $image->images ? $baseUrl . $image->images : null
    //                             ];
    //                         }) ?? []
    //                     ]
    //                 ];
    //             })
    //         ];
    //     });

    //     // Return the formatted data as JSON response
    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Sale orders retrieved successfully',
    //         'sale_orders' => $formattedSaleOrders
    //     ], 200);
    // }


    // public function getOrders(Request $request)
    // {
    //     // Get the filter parameters from the request
    //     $categoryId = $request->input('category_id');
    //     $subCategoryId = $request->input('sub_category_id');
    //     $fromDate = $request->input('from_date');
    //     $toDate = $request->input('to_date');
    //     $orderId = $request->input('order_id'); // Assuming order_id might be passed for a specific order.

    //     // Start building the query for orders
    //     $query = Order::with([
    //         'user_login' => function ($query) {
    //             $query->select('id', 'username', 'email', 'mobile'); // Fetch user details
    //         },
    //         'saleOrders' => function ($query) use ($categoryId, $subCategoryId, $fromDate, $toDate) {
    //             // Filter sale orders by product category, subcategory, and date range
    //             $query->when($categoryId, function ($query) use ($categoryId) {
    //                 $query->whereHas('product', function ($query) use ($categoryId) {
    //                     $query->where('category', $categoryId); // Filter by category
    //                 });
    //             })
    //             ->when($subCategoryId, function ($query) use ($subCategoryId) {
    //                 $query->whereHas('product', function ($query) use ($subCategoryId) {
    //                     $query->where('subcategory', $subCategoryId); // Filter by subcategory
    //                 });
    //             })
    //             ->when($fromDate && $toDate, function ($query) use ($fromDate, $toDate) {
    //                 // Filter by date range if both from_date and to_date are provided
    //                 $query->whereBetween('created_at', [$fromDate, $toDate]);
    //             })
    //             ->with([
    //                 'product' => function ($query) {
    //                     $query->select('id', 'product_name', 'offer_price', 'main_image');
    //                 },
    //                 'addons' => function ($query) {
    //                     $query->with([
    //                         'productAddon' => function ($query) {
    //                             $query->select('id', 'name', 'amount')->with('addonImages');
    //                         }
    //                     ]);
    //                 },
    //             ]);
    //         },
    //     ]);

    //     // Add a filter for a specific order if provided
    //     if ($orderId) {
    //         $query->where('order_id', $orderId);
    //     }

    //     // Execute the query and get the first matching order
    //     $order = $query->first();

    //     // Check if the order exists
    //     if (!$order) {
    //         return response()->json([
    //             'status' => 'false',
    //             'message' => 'Order not found',
    //         ], 404);
    //     }


    //     // Build the response with all order details
    //     $response = [
    //         'order_id' => $order->order_id,
    //         'price' => $order->price,
    //         'payable_price' => $order->payable_price,
    //         'addon_price' => $order->addon_price,
    //         'user_id' => $order->user_id,
    //         'address_id' => $order->address_id,
    //         'transaction_id' => $order->transaction_id,
    //         'coupen_id' => $order->coupen_id,
    //         'discount_used' => $order->discount_used,
    //         'discount_amt' => $order->discount_amt,
    //         'order_status' => $order->order_status,
    //         'user' => [
    //             'username' => $order->user_login->username ?? null,
    //             'email' => $order->user_login->email ?? null,
    //             'mobile' => $order->user_login->mobile ?? null,
    //         ],
    //         'sale_orders' => $order->saleOrders->map(function ($saleOrder) {
    //             return [
    //                 'product_name' => $saleOrder->product->product_name ?? null,
    //                 'product_price' => $saleOrder->product->offer_price ?? null,
    //                 'quantity' => $saleOrder->product->offer_price ?? null,
    //                 'product_image' => $saleOrder->product->main_image ?? null,
    //                 'addons' => $saleOrder->addons->map(function ($addon) {
    //                     return [
    //                         'addon_name' => $addon->productAddon->name ?? null,
    //                         'addon_price' => $addon->productAddon->amount ?? null,
    //                         'addon_image' => $addon->productAddon->addonImages->first()?->images ?? null, // Use the correct field name
    //                     ];
    //                 }),
    //             ];
    //         }),
    //     ];


    //     return response()->json([
    //         'status' => 'true',
    //         'message' => 'Order details retrieved successfully',
    //         'order' => $response,
    //     ], 200);
    // }


    public function getOrders(Request $request)
    {
        // Get the filter parameters from the request
        $fromDate = $request->input('from_date');
        $toDate = $request->input('expire_date');
        $orderId = $request->input('order_id'); // Optional order ID filter

        // Check if both dates are missing
        if (empty($fromDate) || empty($toDate)) {
            return response()->json([
                'status' => 'false',
                'message' => 'No date filter is passed.',
            ], 400); // 400: Bad Request
        }

        // If filtering by date, adjust the format to include the full day range
        if ($fromDate && $toDate) {
            $fromDate = $fromDate . ' 00:00:00';
            $toDate = $toDate . ' 23:59:59';
        }

        // Start building the query for orders
        $query = Order::with([
            'user_login' => function ($query) {
                $query->select('id', 'username', 'email'); // Fetch only username and email
            },
            'saleOrders'
        ]);

        // Apply date filtering on the 'orders' table itself
        if ($fromDate && $toDate) {
            $query->whereBetween('created_at', [$fromDate, $toDate]);
        }

        // Filter for a specific order ID if provided
        if ($orderId) {
            $query->where('order_id', $orderId);
        }

        // Execute the query and get the results
        $orders = $query->get();

        // Check if orders are found
        if ($orders->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No orders found',
            ], 404);
        }

        // Build the response
        $response = $orders->map(function ($order) {
            return [
                'order_id' => $order->order_id,
                'price' => $order->price + $order->addon_price,
                'payable_price' => $order->payable_price,
                'order_date' => $order->created_at->toDateString(), // Format the order date
                'user' => [
                    'username' => $order->user_login->username ?? null,
                    'email' => $order->user_login->email ?? null,
                ],
            ];
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Order details retrieved successfully',
            'orders' => $response,
        ], 200);
    }


    public function showOrderDetails(Request $request)
    {
        // Get the order ID from the request
        $orderId = $request->input('order_id');

        // Fetch the order details with related data
        $order = Order::where('order_id', $orderId)
            ->with([
                'user_login:id,username,email,mobile',
                'saleOrders' => function ($query) {
                    $query->with([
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
                        'material'  // Eager load material relation
                    ]);
                },
            ])
            ->first();

        // Check if the order exists
        if (!$order) {
            return response()->json([
                'status' => 'false',
                'message' => 'Order not found',
            ], 404);
        }


        // Build the response
        $response = [
            'order_id' => $order->order_id,
            'price' => $order->total_amount,
            'payable_price' => $order->payable_price,
            'addon_price' => $order->addon_price,
            'user_id' => $order->user_id,
            'address_id' => $order->address_id,
            'transaction_id' => $order->transaction_id,
            'coupen_id' => $order->coupen_id,
            'discount_used' => $order->discount_used,
            'discount_amt' => $order->discount_amt,
            'order_status' => $order->order_status,
            'order_date' => $order->created_at->format('Y-m-d H:i:s'),
            'user' => [
                'username' => $order->user_login->username ?? null,
                'email' => $order->user_login->email ?? null,
                'mobile' => $order->user_login->mobile ?? null,
            ],
            'sale_orders' => $order->saleOrders->map(function ($saleOrder) {
                return [
                    'product_name'    => $saleOrder->product->product_name ?? null,
                    'vendor_name'     => $saleOrder->product->vendor->shop_name ?? 'Unknown Vendor',
                    'product_price'   => $saleOrder->product->offer_price ?? null,
                    'quantity'        => $saleOrder->quantity ?? 0,
                    'total_amount'    => $saleOrder->total_amount ?? 0,
                    'amount'          => $saleOrder->amount ?? 0,
                    'material_id'     => $saleOrder->material_id ?? 0,
                    'material_amount' => $saleOrder->material_amount ?? 0,
                    'material_name'   => $saleOrder->material->material_name ?? null,
                    'order_status'    => $saleOrder->order_status ?? 0,
                    'addon_amount'    => $saleOrder->addon_amount ?? 0,
                    'seller_id'       => $saleOrder->seller_id ?? 0,
                    'product_image'   => $saleOrder->product->main_image ?? null,
                    'commission_percentage' => $saleOrder->commission_percentage,
                    'addons' => $saleOrder->addons->map(function ($addon) {
                        return [
                            'addon_name'  => $addon->productAddon->name ?? null,
                            'addon_price' => $addon->productAddon->amount ?? null,
                            'addon_image' => $addon->productAddon->addonImages->first()->images ?? null,
                        ];
                    }),
                ];
            }),
        ];

        return response()->json([
            'status' => 'true',
            'message' => 'Order details retrieved successfully',
            'order' => $response,
        ], 200);
    }

    public function recived()
    {

        return view('orders.recived');
    }

    public function getOrderDetails(Request $request)
    {
        $orderId = $request->input('order_id');

        $order = Order::where('order_id', $orderId)
            ->with([
                'user_login:id,username,email,mobile',
                'address',
                'saleOrders.product'
            ])
            ->first();

        if (!$order) {
            return response()->json(['status' => 'false', 'message' => 'Order not found'], 404);
        }

        // Calculate Total Price of Products
        $totalProductPrice = $order->saleOrders->sum('total_amount');
        $discountAmount = $order->discount_amt ?? 0; // Ensure discount is included
        $finalPrice = $totalProductPrice - $discountAmount;

        return response()->json([
            'status' => 'true',
            'order' => [
                'order_id' => $order->order_id,
                'order_date' => $order->created_at->format('Y-m-d'),
                'payable_price' => $finalPrice, // Final price after discount
                'total_product_price' => $totalProductPrice,
                'discount_amt' => $discountAmount,
                'user' => [
                    'username' => $order->user_login->username ?? null,
                    'email' => $order->user_login->email ?? null,
                    'mobile' => $order->user_login->mobile ?? null,
                ],
                'address' => $order->address ? [
                    'name' => $order->address->name,
                    'phone' => $order->address->phone,
                    'pincode' => $order->address->pincode,
                    'state' => $order->address->state,
                    'city' => $order->address->city,
                    'house_building_name' => $order->address->house_building_name,
                    'area_colony' => $order->address->area_colony,
                    'landmark_nearby' => $order->address->landmark_nearby,
                ] : null,
                'sale_orders' => $order->saleOrders->map(function ($saleOrder) {
                    return [
                        'sale_order_id' => $saleOrder->id,
                        'product_id' => $saleOrder->product_id,
                        'product_name' => $saleOrder->product->product_name ?? "N/A",
                        'quantity' => $saleOrder->quantity,
                        'total_price' => $saleOrder->total_amount
                    ];
                })
            ]
        ]);
    }
    public function updateOrderStatus(Request $request)
    {
        // Manually use Validator
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required',
            'order_status' => 'required'
        ]);

        // Check if validation fails
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()]);
        }

        // Find the order by seller_id and seller_order_id
        $order = SaleOrder::where('seller_id', $request->seller_id)
            ->first();

        // Check if the order exists
        if ($order) {
            // Update the order status
            $order->order_status = $request->order_status;
            $order->save();

            return response()->json(['success' => true, 'message' => 'Order status updated successfully.']);
        } else {
            return response()->json(['success' => false, 'message' => 'Order not found.']);
        }
    }
    public function updateOrderStatusInOrder(Request $request)
    {
        $orderId = $request->input('order_id');
        $orderStatus = $request->input('order_status');

        // Find the order
        $order = Order::where('order_id', $orderId)->first();

        if ($order) {
            $saleOrderId = $order->sale_order_id; // Assuming the column is 'sale_order_id'

            // Check if all related orders under the same sale_order_id have status = 5
            $pendingOrders = SaleOrder::where('sale_id', $saleOrderId)
                ->where('order_status', '!=', '5')
                ->count();
            if ($pendingOrders === 0) {
                // All orders are completed (status = 5), proceed to update
                $order->order_status = $orderStatus;
                $order->save();

                return response()->json(['success' => true, 'message' => 'Order status updated successfully']);
            } else {
                // There are still orders that are not completed
                return response()->json(['success' => false, 'message' => 'Cannot update status. All related orders must have Delivered.']);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Order not found']);
        }
    }
}
