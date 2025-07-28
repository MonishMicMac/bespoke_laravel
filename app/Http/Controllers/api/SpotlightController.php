<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Spotlight;
use Illuminate\Http\Request;

class SpotlightController extends Controller
{
    public function spotlightview()
    {
        $imagebaseurl = "http://3.7.112.78/bespoke/public/spotlightimages/";
        // Fetch data from the Spotlight table
        $spotlist = Spotlight::select('id', 'shop_id', 'shop_name', 'background_image', 'price', 'title', 'brand_logo')
            ->where('action', '0')
            ->get();

        // Check if any records are found
        if ($spotlist->isEmpty()) {
            // Return a response with status false if no records are found
            return response()->json([
                'status' => 'false',
                'message' => 'No spotlist found.',
                'data' => []
            ]);
        }

        // Add base URL to img_path for each banner
        $spotlist = $spotlist->map(function ($spotlist) use ($imagebaseurl) {
            $spotlist->background_image = $imagebaseurl . $spotlist->background_image;
            return $spotlist;
        });

        $spotlist = $spotlist->map(function ($spotlist) use ($imagebaseurl) {
            $spotlist->brand_logo = $imagebaseurl . $spotlist->brand_logo;
            return $spotlist;
        });

        // Return a response with status true if records are found
        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $spotlist
        ]);
    }
}
