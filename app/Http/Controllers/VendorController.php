<?php

namespace App\Http\Controllers;

use App\Models\VendorLogin;
use Illuminate\Http\Request;

class VendorController extends Controller
{

    public function view(Request $request)
    {
        // Retrieve filtering inputs
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $approvalStatus = $request->input('approve_status');

        // Query the database only if filters are applied
        $vendors = null; // Default value if no filters are applied
        $vendors = VendorLogin::query();

        if ($fromDate || $toDate || $approvalStatus !== null) {
       
            if ($fromDate) {
                $vendors->whereDate('created_at', '>=', $fromDate);
            }

            if ($toDate) {
                $vendors->whereDate('created_at', '<=', $toDate);
            }

            if ($approvalStatus !== null) {
                $vendors->where('approval_status', $approvalStatus);
            }

           
        }
        $vendors = $vendors->where('action', '0')->get();
        // Pass data to the view
        return view('vendors.index', compact('vendors'));
    }


    public function edit($id)
    {
        $vendor = VendorLogin::find($id);
        if (!$vendor) {
            return redirect()->route('vendor.view')->with('error', 'Vendor not found.');
        }

        return view('vendors.edit', compact('vendor'));
    }

    public function update(Request $request, $id)
    {
        $vendor = VendorLogin::find($id);
        if (!$vendor) {
            return redirect()->route('vendor.view')->with('error', 'Vendor not found.');
        }
 
        $validated = $request->validate([
            'username' => 'required|string|max:255',
            'email' => 'required|email|unique:vendor_login,email,' . $id,
            'mobile_no' => 'required|string|max:15|unique:vendor_login,mobile_no,' . $id,
        ]);

        
        $vendor->update($validated);

        return redirect()->route('vendor.view')->with('success', 'Vendor updated successfully.');
    }

    public function destroy($id)
    {
        $vendor = VendorLogin::find($id);
        if (!$vendor) {
            return redirect()->route('vendor.view')->with('error', 'Vendor not found.');
        }

        $vendor->update(['action' => '1']);
        return redirect()->route('vendor.view')->with('success', 'Vendor deleted successfully.');
    }

    public function updateStatus(Request $request)
    {
        // Validation rules
        $rules = [
            'id' => 'required|exists:vendor_login,id',
            'approval_status' => 'required|in:1,2', // Approval or Decline
        ];

        // Only validate title and rating if approving
        if ($request->approval_status == 1) {
            $rules['title'] = 'required|string|max:255';
            $rules['rating'] = 'required|numeric|min:1|max:5';
        }

        // Validate decline_remarks if declining
        if ($request->approval_status == 2) {
            $rules['decline_remarks'] = 'required|string|max:1000'; // Remarks for declining
        }

        $request->validate($rules);

        // Find vendor
        $vendor = VendorLogin::findOrFail($request->id);

        // Prepare data to update
        $data = ['approval_status' => $request->approval_status];

        // If approving, add title and rating to the data
        if ($request->approval_status == 1) {
            $data['title'] = $request->title;
            $data['rating'] = $request->rating;
        }

        // If declining, add decline_remarks to the data
        if ($request->approval_status == 2) {
            $data['decline_remarks'] = $request->decline_remarks; // Correct field name
        }

        // Update the vendor record
        $vendor->update($data);

        // Return success message
        $message = $request->approval_status == 1
            ? 'Vendor approved successfully'
            : 'Vendor declined successfully';

        return response()->json(['status' => 'success', 'message' => $message]);
    }

    public function show($id)
    {
        $vendor = VendorLogin::find($id);

        // dd($vendor);
        if ($vendor) {
            return response()->json([
                'success' => true,
                'vendor' => $vendor,
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Vendor not found.',
            ]);
        }
    }
}
