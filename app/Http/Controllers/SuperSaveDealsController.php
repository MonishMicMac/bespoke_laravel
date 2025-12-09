<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SuperSaveDeals;
use App\Models\VendorLogin;
use Illuminate\Http\Request;

class SuperSaveDealsController extends Controller
{
    public function index()
    {

        $supersaverdeals = SuperSaveDeals::all()->where('action', '0');
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all();
        return view('supersaver.index', ['supersavedeals' => $supersaverdeals, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required',
            'name' => 'required',
            'product_id' => 'required',
            'super_save_deals_title' => 'required',
            'super_save_deals_price' => 'required',
            'super_save_deals_brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $supersaverdeals = new SuperSaveDeals();

        $imageName = null;
        if ($request->brand_logo) {
            $imageName = time() . '.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('supersaverdealsimages'), $imageName);
        }
        $supersaverdeals->type = $request->type;
        $supersaverdeals->name = $request->name;
        $supersaverdeals->product_id = $request->product_id;
        $supersaverdeals->title = $request->super_save_deals_title;
        $supersaverdeals->price = $request->super_save_deals_price;
        $supersaverdeals->brand_logo = $imageName;

        $supersaverdeals->save();
        return back();
    }
    public function edit($id)
    {
        $supersaveredit = SuperSaveDeals::where('id', $id)->first();
        $productdetails = Product::all();
        $vendordetails = VendorLogin::all();
        return view("supersaver.edit", ['supersaveredit' => $supersaveredit, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails]);
    }
    public function update(Request $request, $id)
    {


        $request->validate([
            'type' => 'nullable',
            'name' => 'nullable',
            'product_id' => 'nullable',
            'super_save_deals_title' => 'nullable',
            'super_save_deals_price' => 'nullable',
            'super_save_deals_brand_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $supersaverdealsupdate = SuperSaveDeals::where('id', $id)->first();

        if ($request->hasFile('img_path')) {
            $imageName = time() . '.' . $request->brand_logo->extension();
            $request->brand_logo->move(public_path('supersaverdealsimages'), $imageName);
            $supersaverdealsupdate->brand_logo = $imageName; // Update the image path
        }

        if ($request->type) {
            $supersaverdealsupdate->type = $request->type;
        }

        if ($request->name) {
            $supersaverdealsupdate->name = $request->name;
        }

        if ($request->product_id) {
            $supersaverdealsupdate->product_id = $request->product_id;
        }

        if ($request->super_save_deals_title) {
            $supersaverdealsupdate->title = $request->super_save_deals_title;
        }

        if ($request->super_save_deals_price) {
            $supersaverdealsupdate->price = $request->super_save_deals_price;
        }

        $supersaverdealsupdate->save();
        return redirect()->route('supersaverdeals.create')->with('success', 'Supersaver Deals updated successfully.');
    }
    public function delete($id)
    {
        $supersaverdealsdestroy = SuperSaveDeals::where('id', $id)->first();
        $supersaverdealsdestroy->action = '1';
        $supersaverdealsdestroy->save();
        return back();
    }


    
}
