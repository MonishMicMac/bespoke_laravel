<?php

use App\Http\Controllers\api\AppBannerController;
use App\Http\Controllers\api\CategoryController;
use App\Http\Controllers\api\DesignerController;
use App\Http\Controllers\api\DesignerWishlistController;
use App\Http\Controllers\api\SpotlightController;
use App\Http\Controllers\api\UsersController;
use App\Http\Controllers\api\VendorController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\api\CurrentDealsController;
use App\Http\Controllers\api\ShopWishlistController;

use App\Http\Controllers\api\WomenWearController;

use App\Http\Controllers\api\UserProductController;
use App\Http\Controllers\api\VersionController;
use App\Http\Controllers\api\PromoContoller;

use App\Http\Controllers\api\MessagesController;
use App\Http\Controllers\api\OrderController;
use App\Http\Controllers\SubCatController;
use App\Http\Controllers\api\FavouritesController;
use App\Http\Controllers\api\SuperSaveDealsController;
use App\Http\Controllers\UserAddressController;

use App\Http\Controllers\api\ReviewContoller;
use App\Http\Controllers\api\FirebaseController;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });



Route::post('vendor/signup', [VendorController::class, 'store']);
Route::put('vendor/edit/{id}', [VendorController::class, 'update']);

Route::get('vendor/login', [VendorController::class, 'login']);
Route::get('vendor/otp', [VendorController::class, 'sendOtp']);
Route::get('vendor/forgot/password/otp', [VendorController::class, 'sendOtp']);
Route::get('vendor/forgot/password/set', [VendorController::class, 'verifyOtpAndResetPassword']);
Route::get('vendor/reset/password/set', [VendorController::class, 'changePassword']);

Route::post('user/signup', [UsersController::class, 'store']);
Route::get('/user/view/{id}', [UsersController::class, 'view']);

Route::post('user/edit/{id}', [UsersController::class, 'update']);
Route::post("/send-otp", [UsersController::class, 'sendmail']);
Route::get('user/login', [UsersController::class, 'login']);
Route::get('user/forgot/password/otp', [UsersController::class, 'sendOtpForUser']);
Route::get('user/forgot/password/set', [UsersController::class, 'verifyOtpAndResetPasswordForUser']);
Route::get('user/reset/password/set', [UsersController::class, 'changePasswordForUser']);


Route::get('category/view', [CategoryController::class, 'view']);

Route::get('homepage/view', [AppBannerController::class, 'homepageview']);

Route::get('spotlight/view', [SpotlightController::class, 'spotlightview']);

Route::get('designer/view', [DesignerController::class, 'designerview']);

Route::get('currentdeals/view', [CurrentDealsController::class, 'currentdealsview']);

Route::get('supersavedeals/view', [SuperSaveDealsController::class, 'supersavedealsview']);

Route::get('womenwear/view', [WomenWearController::class, 'womenwearview']);

Route::get('version/{id}', [VersionController::class, 'versionview']);

// Route::get('designerlist/view', [DesignerController::class, 'designerlistview']);

// show subcategory list

Route::get('view/subcategory', [SubCatController::class, 'subcategorylist']);


Route::get('designerlist/view/{user_id?}', [DesignerController::class, 'designerlistview']);


Route::post('favorite/vendor', [DesignerWishlistController::class, 'addToWishlist']);
Route::post('remove/favorite/vendor', [DesignerWishlistController::class, 'removeFromWishlist']);

Route::post('addtoshopwishlist', [ShopWishlistController::class, 'addToShopWishlist']);

Route::post('adddesignerportfolio', [DesignerController::class, 'addDesignerPortfolio']);

Route::get('designer/product', [DesignerController::class, 'designerProductList']);


Route::get('shoplist/view', [VendorController::class, 'shoplistview']);
Route::get('shoplist/product', [VendorController::class, 'shopProductList']);


//product
Route::prefix('vendor')->group(function () {
    Route::get('category/view', [CategoryController::class, 'view']);
    Route::get('category/type', [CategoryController::class, 'getCategoryTypes']);
    Route::get('category/list', [CategoryController::class, 'getCategory']);

    Route::post('add/product', [ProductController::class, 'store']);
    // Route::post('add/productnew', [ProductController::class, 'store']);

    Route::get('product/view', [ProductController::class, 'view']);
    Route::get('show/product', [ProductController::class, 'getProductsDetails']);

    Route::put('product/edit/{id}', [ProductController::class, 'editProduct']);
    Route::put('product/image/edit/{id}', [ProductController::class, 'editProductImage']);
    Route::put('product/addon/edit/{id}', [ProductController::class, 'editAddons']);
    Route::put('product/addon/imageEdit/{id}', [ProductController::class, 'editAddonImages']);
    Route::get('product/{productId}/sizes', [ProductController::class, 'getProductSizes']);

    Route::post('/product/onoff', [ProductController::class, 'productonoff']);

    Route::post('/product/catelogue', [ProductController::class, 'productcatelogue']);
});


//user product show 
Route::get('show/product', [UserProductController::class, 'getProductDetails']);


//add user favorite 
Route::get("add/favorite", [FavouritesController::class, 'addfavorite']);
Route::get("remove/favorite", [FavouritesController::class, 'removeFavorite']);
Route::get("show/favorite", [FavouritesController::class, 'showfavorite']);
Route::get("add/cart", [UserProductController::class, 'addcart']);
Route::get("edit/cart", [UserProductController::class, 'editCart']);
Route::post("delete/cart", [UserProductController::class, 'deleteCart']);
Route::get('/user-favorites/{user_id}', [UserProductController::class, 'getUserFavorites']);
Route::get('/user-cart/{user_id}', [UserProductController::class, 'getUserCart']);

Route::post('/send-message', [ProductController::class, 'sendMessage']);
Route::post('/messages', [ProductController::class, 'getMessages']);
Route::post('/chat-messages', [ProductController::class, 'getChatMessages']);
Route::post('/add/address', [UserAddressController::class, 'store']);
Route::get('/view/address', [UserAddressController::class, 'index']);
Route::post('/edit/address', [UserAddressController::class, 'update']);
Route::post('/delete/address', [UserAddressController::class, 'destroy']);

// order api 

Route::post('/order/add', [OrderController::class, 'order']);
Route::get('/order/details', [OrderController::class, 'showOrderDetails']);
Route::get('/order/list', [OrderController::class, 'getUserOrders']);


Route::get('/vendor/order/details', [OrderController::class, 'getVendorOrders']);
Route::post('/vendor/order/update', [OrderController::class, 'updateOrderStatus']);
Route::get('/vendor/OrderDetails', [OrderController::class, 'showSaleOrderDetails']);
Route::get('/vendor/getOrderDetail', [OrderController::class, 'getOrderDetail']);



Route::post('/store_review', [ReviewContoller::class, 'storeReview']);

Route::get('/promocode', [PromoContoller::class, 'index']);
Route::post('/send-notification', [FirebaseController::class, 'sendNotification']);
Route::post('/update-fcm', [FirebaseController::class, 'userupdatefcm']);
