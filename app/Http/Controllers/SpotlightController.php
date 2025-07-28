<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Spotlight;
use App\Models\VendorLogin;
use Illuminate\Http\Request;

class SpotlightController extends Controller
{
    public function index()
    {

        $spotlight = Spotlight::all()->where('action', '0');
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all()->where('vendor_type', '1');
        return view('spotlight.index', ['spotlights' => $spotlight, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function store(Request $request)
    {

        // dd($request);
        // exit;
        // Validate the request
        $request->validate([
            'shop_id' => 'required',
            'shop_name' => 'required',
            'img_path' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048', // Validate the image file
            'price' => 'required|numeric',
            'title' => 'required',
            'brand_logo' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048', // Validate the image file',
        ]);

        // Handle the image uploads
        $backgroundImage = null;
        $brandLogo = null;

        if ($request->hasFile('img_path')) {
            $backgroundImage = time() . '_background.' . $request->img_path->extension();
            $request->img_path->move(public_path('spotlightimages'), $backgroundImage);
        }

        if ($request->hasFile('brand_logo')) {
            $brandLogo = time() . '_logo.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('spotlightimages'), $brandLogo);
        }

        // Create a new Spotlight instance and save the data
        $spotlight = new Spotlight();
        $spotlight->shop_id = $request->shop_id;
        $spotlight->shop_name = $request->shop_name;
        $spotlight->background_image = $backgroundImage; // Save the uploaded background image path
        $spotlight->brand_logo = $brandLogo; // Save the uploaded brand logo path
        $spotlight->price = $request->price;
        $spotlight->title = $request->title;
        $spotlight->save();

        // Return success response or redirect
        return redirect()->back()->with('success', 'Spotlight created successfully!');
    }
    public function edit($id)
    {
        $spotlightedit = Spotlight::where('id', $id)->first();
        $vendordetails = VendorLogin::where('vendor_type', '1')->get();
        return view('spotlight.edit', ['spotlightedit' => $spotlightedit, 'vendordetails' => $vendordetails]);
    }
    public function update(Request $request, $id)
    {
        $spotlightupdate = Spotlight::find($id);

        if (!$spotlightupdate) {
            return redirect()->back()->with('error', 'Record not found.');
        }

        // Validate the request
        $request->validate([
            'shop_id' => 'nullable',
            'shop_name' => 'nullable',
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'price' => 'nullable',
            'title' => 'nullable',
            'brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048', // Allow nullable brand_logo
        ]);

        if ($request->hasFile('img_path')) {
            $backgroundImage = time() . '_background.' . $request->img_path->extension();
            $request->img_path->move(public_path('spotlightimages'), $backgroundImage);
            $spotlightupdate->background_image = $backgroundImage; // Update the image path
        }

        if ($request->hasFile('brand_logo')) {
            $brandLogo = time() . '_logo.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('spotlightimages'), $brandLogo);
            $spotlightupdate->brand_logo = $brandLogo; // Update the image path
        }

        // Update other fields
        if ($request->shop_id) {
            $spotlightupdate->shop_id = $request->shop_id;
        }
        if ($request->shop_name) {
            $spotlightupdate->shop_name = $request->shop_name;
        }
        if ($request->price) {
            $spotlightupdate->price = $request->price;
        }
        if ($request->title) {
            $spotlightupdate->title = $request->title;
        }
        $spotlightupdate->save();

        return redirect()->route('spotlight.create')->with('success', 'Spotlight updated successfully.');
    }
    public function destroy($id)
    {
        $spotlightdestroy = Spotlight::find($id);
        $spotlightdestroy->action = '1';
        $spotlightdestroy->save();
        return redirect()->route('spotlight.create')->with('success', 'Spotlight Deleted Successfully');
    }
}
