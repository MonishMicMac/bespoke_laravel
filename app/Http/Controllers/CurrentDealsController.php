<?php

namespace App\Http\Controllers;

use App\Models\CurrentDeals;
use App\Models\Product;
use App\Models\VendorLogin;
use Illuminate\Http\Request;

class CurrentDealsController extends Controller
{
    public function index()
    {
        $productdetails = Product::all();
        $vendoroption = VendorLogin::all();
        $vendordetails = VendorLogin::all();
        $currentdeals = CurrentDeals::all()->where('action', 0);
        return view('currentDeals.index', ['vendoroption' => $vendoroption, 'productdetails' => $productdetails, 'vendordetails' => $vendordetails, 'currentdeals' => $currentdeals]);
    }
    public function store(Request $request)
    {

        $request->validate([
            'type' => 'required',
            'name' => 'required',
            'product_id' => 'required',
        ]);

        $currentdeals = new CurrentDeals();


        $currentdeals->type = $request->type;
        $currentdeals->name = $request->name;
        $currentdeals->product_id = $request->product_id;
        $currentdeals->save();
        return back();
    }
    public function edit($id)
    {
        $productdetails = Product::all();
        $vendoroption = VendorLogin::all();
        $vendordetails = VendorLogin::all();
        $currentdealsedit = CurrentDeals::where('id', $id)->first();
        return view('currentDeals.edit', ['currentdealsedit' => $currentdealsedit, 'productdetails' => $productdetails, 'vendoroption' => $vendoroption, 'vendordetails' => $vendordetails]);
    }
    public function update(Request $request, $id)
    {
        $request->validate([
            'type' => 'nullable',
            'name' => 'nullable',
            'product_id' => 'nullable',
        ]);

        $currentdealsupdate = CurrentDeals::where('id', $id)->first();

        if ($request->type) {
            $currentdealsupdate->type = $request->type;
        }
        if ($request->name) {
            $currentdealsupdate->name = $request->name;
        }
        if ($request->product_id) {
            $currentdealsupdate->product_id = $request->product_id;
        }

        $currentdealsupdate->save();
        return redirect()->route('currentdeals.create');
    }
    public function delete($id)
    {

        $currentdeals = CurrentDeals::where('id', $id)->first();
        $currentdeals->action = '1';
        $currentdeals->save();
        return back();
    }
}
