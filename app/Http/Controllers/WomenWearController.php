<?php

namespace App\Http\Controllers;

use App\Models\WomenWear;
use App\Models\VendorLogin;
use App\Models\Product;

use Illuminate\Http\Request;

class WomenWearController extends Controller
{
    public function index()
    {

        $womenwear = WomenWear::all()->where('action', '0');
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all();
        return view('womenwear.index', ['womenwear' => $womenwear, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required',
            'name' => 'required',
            'product_id' => 'required',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $womenwear = new WomenWear();

        $imageName = null;
        if ($request->brand_logo) {
            $imageName = time() . '.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('womenweartopsellerimages'), $imageName);
        }

        $womenwear->type = $request->type;
        $womenwear->name = $request->name;
        $womenwear->product_id = $request->product_id;
        $womenwear->brand_logo = $imageName;


        $womenwear->save();
        return back();
    }
    public function edit($id)
    {
        $womenwearedit = WomenWear::where('id', $id)->first();
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all();
        return view("womenwear.edit", ['womenwearedit' => $womenwearedit, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function update(Request $request, $id)
    {
        // dd($request);

        $request->validate([
            'type' => 'required',
            'name' => 'required',
            'product_id' => 'required',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',

        ]);

        $womenwearupdate = WomenWear::where('id', $id)->first();

        if ($request->hasFile('brand_logo')) {
            $imageName = time() . '.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('womenweartopsellerimages'), $imageName);
            $womenwearupdate->brand_logo = $imageName; // Update the image path
        }

        if ($request->type) {
            $womenwearupdate->type = $request->type;
        }
        if ($request->name) {
            $womenwearupdate->name = $request->name;
        }
        if ($request->product_id) {
            $womenwearupdate->product_id = $request->product_id;
        }

        $womenwearupdate->save();
        return redirect()->route('womenwear.create')->with('success', 'Women Wear Top Seller updated successfully.');
    }
    public function delete($id)
    {
        $womenweardestroy = WomenWear::where('id', $id)->first();
        $womenweardestroy->action = '1';
        $womenweardestroy->save();
        return back();
    }
}
