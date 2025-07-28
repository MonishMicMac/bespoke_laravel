<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Version;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    public function versionview($id)
    {
        $versionview = Version::select('id', 'version', 'link')->where('id', $id)->get();
        if ($versionview->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Data Found',
                'data' => []
            ]);
        }


        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved Successfully',
            'data' => $versionview
        ]);
    }
}
