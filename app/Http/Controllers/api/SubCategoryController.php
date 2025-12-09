<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Measurement;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubCategoryController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        $query = Subcategory::with(['category', 'measurements'])
            ->where('action', '0')
            ->orderBy('id', 'desc');

        if ($search) {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $data = $query->paginate($perPage);

        return response()->json(['status' => true, 'data' => $data]);
    }

    public function getMetaData()
    {
        // Fetching all active categories and measurements for dropdowns
        $categories = Category::where('action', '0')->get();
        $measurements = Measurement::where('action', '0')->get();

        return response()->json([
            'status' => true,
            'categories' => $categories,
            'measurements' => $measurements
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_type' => 'required|in:1,2,3,4',
            'category_id' => 'required|exists:categories,id',
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subcategories', 'name')->where(function ($query) use ($request) {
                    return $query->where('category_id', $request->category_id)->where('action', '0');
                }),
            ],
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'measurement_ids' => 'nullable' 
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imgPath = null;
        if ($request->hasFile('img_path')) {
            $imgPath = $request->file('img_path')->store('subcategories', 'public');
        }

        $subcategory = Subcategory::create([
            'name' => $request->name,
            'category_type' => $request->category_type,
            'category_id' => $request->category_id,
            'img_path' => $imgPath,
            'action' => '0',
        ]);

        if ($request->measurement_ids) {
            // Handle array sent as string "1,2,3" or actual array
            $ids = is_array($request->measurement_ids) ? $request->measurement_ids : explode(',', $request->measurement_ids);
            $subcategory->measurements()->attach($ids);
        }

        // Reload relationship so frontend can display category name immediately if needed
        $subcategory->load('category');

        return response()->json(['status' => true, 'message' => 'Subcategory created successfully', 'subcategory' => $subcategory]);
    }

    public function update(Request $request, $id)
    {
        $subcategory = Subcategory::find($id);
        if (!$subcategory) return response()->json(['message' => 'Not found'], 404);

        $validator = Validator::make($request->all(), [
            'category_type' => 'required|in:1,2,3,4',
            'category_id' => 'required|exists:categories,id',
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subcategories', 'name')->where(function ($query) use ($request) {
                    return $query->where('category_id', $request->category_id)->where('action', '0');
                })->ignore($id),
            ],
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('img_path')) {
            if ($subcategory->img_path) {
                Storage::delete('public/' . $subcategory->img_path);
            }
            $subcategory->img_path = $request->file('img_path')->store('subcategories', 'public');
        }

        $subcategory->update([
            'name' => $request->name,
            'category_type' => $request->category_type,
            'category_id' => $request->category_id,
            'img_path' => $subcategory->img_path,
        ]);

        if ($request->has('measurement_ids')) {
             $ids = is_array($request->measurement_ids) ? $request->measurement_ids : explode(',', $request->measurement_ids);
             $subcategory->measurements()->sync($ids);
        }

        $subcategory->load('category'); // Load relation for frontend update

        return response()->json(['status' => true, 'message' => 'Subcategory updated successfully', 'subcategory' => $subcategory]);
    }

    public function destroy($id)
    {
        $subcategory = Subcategory::find($id);
        if (!$subcategory) return response()->json(['message' => 'Not found'], 404);

        $subcategory->action = '1'; // Soft delete flag
        $subcategory->save();

        return response()->json(['status' => true, 'message' => 'Subcategory deleted successfully']);
    }
}