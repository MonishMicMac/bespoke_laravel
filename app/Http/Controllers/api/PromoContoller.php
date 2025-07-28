<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;

use App\Models\Promocode;

date_default_timezone_set('Asia/Kolkata');
class PromoContoller extends Controller
{
    public function index()
    {
        $activePromoCodes = PromoCode::where('action', '1')->where('status','0')
            ->where(function ($query) {
                $query->whereNull('from_date')
                    ->orWhere('from_date', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expire_date')
                    ->orWhere('expire_date', '>=', now());
            })
            ->get(['code', 'discount', 'discount_type', 'from_date', 'expire_date']); // Specify the columns you need
    
        // ✅ Properly check if the result is empty
        if ($activePromoCodes->isEmpty()) {
            return response()->json([
                "status" => "false",
                "message" => "No active promo codes found."
            ]);
        }
    
        return response()->json([
            "status" => "true",
            "message" => "Active promo codes retrieved successfully.",
            "data" => $activePromoCodes
        ]);
    }
    
    


}
