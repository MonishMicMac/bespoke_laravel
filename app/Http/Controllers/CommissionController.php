<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use Illuminate\Http\Request;

class CommissionController extends Controller
{
    // Display the list of commissions
    public function index()
    {
        // Use 'where' before 'get()' for better query performance
        $commission = Commission::where('action', '0')->get();
        return view('commission.index', ['commission' => $commission]);
    }

    // Store new commission
    public function store(Request $request)
    {
        $request->validate([
            'add_commission' => 'required|numeric'
        ]);

        $commission = new Commission();
        $commission->commission_percentage = $request->add_commission;
        $commission->save();

        return back()->with('success', 'Commission added successfully!');
    }

    // Show the edit form for a specific commission
    public function edit($id)
    {
        $commission = Commission::findOrFail($id); // Get the record or throw 404
        return view('commission.edit', ['commission' => $commission]);
    }

    // Update the specified commission
    public function update(Request $request, $id)
    {
        $request->validate([
            'edit_commission' => 'required|numeric'
        ]);

        $commission = Commission::findOrFail($id);
        $commission->commission_percentage = $request->edit_commission;
        $commission->save();

        return redirect()->route('commission.index')->with('success', 'Commission updated successfully!');
    }

    // Soft delete the specified commission by updating action to 1
    public function destroy($id)
    {
        $commission = Commission::findOrFail($id);
        $commission->action = '1'; // Mark as deleted
        $commission->save();

        return back()->with('success', 'Commission deleted successfully!');
    }
}
