<?php

namespace App\Http\Controllers;

use App\Models\Designer;
use App\Models\Product;
use App\Models\VendorLogin;
use Illuminate\Http\Request;

class DesignerController extends Controller
{
    public function index()
    {
        $designer = Designer::all()->where('action', 0);
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all()->where('vendor_type', 2);
        return view('designers.index', ['designers' => $designer, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function store(Request $request)
    {
        // dd($request);

        $request->validate([
            'designer_name' => 'required',
            'designer_title' => 'required',
            'img_path' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048', // Validate the image file
            'designer_rating' => 'required|numeric',

        ]);

        // Handle the image upload
        $imageName = null;
        if ($request->hasFile('img_path')) {
            $imageName = time() . '.' . $request->img_path->extension();
            $request->img_path->move(public_path('designerimages'), $imageName);
        }

        $designer = new Designer();
        $designer->designer_id = $request->designer_id;
        $designer->designer_name = $request->designer_name;
        $designer->designer_image = $imageName;
        $designer->designer_title = $request->designer_title;
        $designer->designer_rating = $request->designer_rating;
        $designer->save();
        return back();
    }
    public function edit($id)
    {
        $designeredit = Designer::where('id', $id)->first();
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all()->where('vendor_type', 2);
        return view('designers.edit', ['designeredits' => $designeredit, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function update(Request $request, $id)
    {

        $designerupdate = Designer::where('id', $id)->first();
        // dd($request);
        $request->validate([
            'designer_name' => 'nullable',
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'designer_title' => 'nullable',
            'designer_rating' => 'nullable|numeric',

        ]);

        if ($request->hasFile('img_path')) {
            $imageName = time() . '.' . $request->img_path->extension();
            $request->img_path->move(public_path('designerimages'), $imageName);
            $designerupdate->designer_image = $imageName; // Update the image path
        }
        if ($request->designer_id) {
            $designerupdate->designer_id = $request->designer_id;
        }

        if ($request->designer_name) {
            $designerupdate->designer_name = $request->designer_name;
        }

        if ($request->designer_title) {
            $designerupdate->designer_title = $request->designer_title;
        }

        if ($request->designer_rating) {
            $designerupdate->designer_rating = $request->designer_rating;
        }

        $designerupdate->save();
        return redirect()->route('designer.create');
    }
    public function delete($id)
    {
        $designerdelete = Designer::where('id', $id)->first();
        $designerdelete->action = '1';
        $designerdelete->save();
        return back();
    }
}
