<?php

namespace App\Http\Controllers;

use App\Models\UserAddress;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class UserAddressController extends Controller
{

    public function store(Request $request)
    {
        $rules = [
            'user_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:15',
            'pincode' => 'required|string|max:6',
            'state' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'house_building_name' => 'nullable|string|max:255',
            'area_colony' => 'nullable|string|max:255',
            'landmark_nearby' => 'nullable|string|max:255',
            'type' => 'required|string|max:50',
            'lat' => 'nullable|string|max:50',
            'long' => 'nullable|string|max:50',
        ];
    
        // Create a Validator instance
        $validator = Validator::make($request->all(), $rules);
    
        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => "false",
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
            ]);
        }
    
        // Store the new address
        $userAddress = UserAddress::create($validator->validated());
    
        // Fetch all addresses of the user
        $userAddresses = UserAddress::where('user_id', $request->user_id)->where('action','0')->get();
    
       

        return response()->json([
            'status' => "true",
            'message' => 'User address added successfully ',
            'data' => $userAddresses, // Return all remaining addresses of the user
        ], 200);
    }
    

    public function index(Request $request)
    {
        // Optional: Filter by user_id if provided
        $query = UserAddress::where('action','0');
    
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
       
        // Fetch all matching records
        $userAddresses = $query->get();
        // Return response
        return response()->json([
            'status' => "true",
            'message' => 'User addresses fetched successfully.',
            'data' => $userAddresses,
        ]);
    }


    public function update(Request $request)
    {
        // Define validation rules
        $rules = [
            'address_id' => 'required|integer|exists:user_addresses,id',
            'user_id' => 'required|integer',
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:15',
            'pincode' => 'nullable|string|max:6',
            'state' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'house_building_name' => 'nullable|string|max:255',
            'area_colony' => 'nullable|string|max:255',
            'landmark_nearby' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:50',
            'lat' => 'nullable|string|max:50',
            'long' => 'nullable|string|max:50',
        ];
    
        // Create a Validator instance
        $validator = Validator::make($request->all(), $rules);
    
        // Check if validation fails
        if ($validator->fails()) {
            return response()->json([
                'status' => "false",
                'message' => 'Validation errors occurred.',
                'errors' => $validator->errors(),
                'data' => [] // Empty data array for consistency
            ], 200);
        }
    
        // Retrieve address ID
        $id = $request->address_id;
    
        // Find the address by ID
        $userAddress = UserAddress::find($id);
    
        if (!$userAddress) {
            return response()->json([
                'status' => "false",
                'message' => 'Address not found.',
                'data' => []
            ], 200);
        }
    
        // Ensure the address belongs to the user (security check)
        if ($userAddress->user_id != $request->user_id) {
            return response()->json([
                'status' => "false",
                'message' => 'Unauthorized: This address does not belong to you.',
                'data' => []
            ], 200);
        }
    
        // Update only provided fields
        $userAddress->fill($validator->validated())->save();
    
        // Fetch all addresses of the user
        $userAddresses = UserAddress::where('user_id', $request->user_id)
            ->where('action', '0') // Ensure fetching only active addresses
            ->get();
    
        return response()->json([
            'status' => "true",
            'message' => 'User address updated successfully.',
            'data' => $userAddresses, // Return all addresses of the user
        ], 200);
    }
    

    public function destroy(Request $request)
    {
        // Validate request
        $request->validate([
            'address_id' => 'required|integer|exists:user_addresses,id',
        ]);
    
        // Find the address
        $userAddress = UserAddress::where('id', $request->address_id)->first();
    
        // Check if address exists
        if (!$userAddress) {
            return response()->json([
                'status' => "false",
                'message' => 'Address not found.',
                'data' => []
            ], 200);
        }
    
        // Get user ID before soft deleting
        $userId = $userAddress->user_id;
    
        // Soft delete by updating 'action' to '1'
        $userAddress->update(['action' => '1']);
    
        // Fetch all active addresses of the user after deletion
        $userAddresses = UserAddress::where('user_id', $userId)
            ->where('action', '0') // Fetch only active addresses
            ->get();
    
        return response()->json([
            'status' => "true",
            'message' => 'User address deleted successfully (soft delete).',
            'data' => $userAddresses, // Return all remaining addresses of the user
        ], 200);
    }
    


}
