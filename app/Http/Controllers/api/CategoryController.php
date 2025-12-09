<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Validator;
use Illuminate\Validation\Rule;
class CategoryController extends Controller
{
    public function view()
    {
        // Base URL for images
        $imgbase_path = "http://3.7.112.78/bespoke/storage/app/public/";

        // Fetch categories where action is 0 and select only the required fields
        $categoriesview = Category::select('id', 'name', 'type', 'img_path', 'action')
            ->where('action', '0')
            ->get();

        // Fetch subcategories where action is 0 and select only the required fields
        $subcategoriesview = Subcategory::select('id', 'name', 'category_id', 'category_type', 'img_path', 'action')
            ->where('action', '0')
            ->get();

        // Check if both categories and subcategories exist
        if ($categoriesview->isEmpty() && $subcategoriesview->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No records found',
            ]);
        }

        // Append base URL to image paths for subcategories
        $subcategoriesview->map(function ($subcategory) use ($imgbase_path) {
            $subcategory->img_path = $imgbase_path . $subcategory->img_path;
            return $subcategory;
        });

        // Map subcategories to their respective categories and append base URL to category images
        $categoriesview->map(function ($category) use ($subcategoriesview, $imgbase_path) {
            $category->img_path = $imgbase_path . $category->img_path; // Append base URL to category image
            $category->subcategories = $subcategoriesview->where('category_id', $category->id)->values();
            return $category;
        });

        // Return success response with categories (including nested subcategories)
        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully',
            'categories' => $categoriesview,
        ]);
    }


    public function getCategoryTypes()
    {
        $categories = [
            ['id' => 1, 'name' => 'Mens Wear'],
            ['id' => 2, 'name' => 'Women Wear'],
            ['id' => 3, 'name' => 'Kids Wear'],
            ['id' => 4, 'name' => 'Unisex Wear'],
        ];

        return response()->json([
            'status' => 'true',
            'message' => 'Category types retrieved successfully',
            'data' => $categories
        ], 200);
    }

    public function getCategory(Request $request)
    {
        $categoryType=$request->category_type;
        // Base URL for images
        $imgbase_path = "http://3.7.112.78/bespoke/storage/app/public/";

        // Fetch categories where action is 0 and select only the required fields
        $categoriesview = Category::select('id', 'name', 'type', 'img_path', 'action')
            ->where('action', '0')->where('type', $categoryType)
            ->get();

        // Fetch subcategories where action is 0 and select only the required fields
        $subcategoriesview = Subcategory::select('id', 'name', 'category_id', 'category_type', 'img_path', 'action')
            ->where('action', '0')
            ->get();

        // Check if both categories and subcategories exist
        if ($categoriesview->isEmpty() && $subcategoriesview->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No records found',
            ]);
        }

   

        // Map subcategories to their respective categories and append base URL to category images
        $categoriesview->map(function ($category) use ($subcategoriesview, $imgbase_path) {
            $category->img_path = $imgbase_path . $category->img_path; // Append base URL to category image
          
            return $category;
        });

        // Return success response with categories (including nested subcategories)
        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully',
            'categories' => $categoriesview,
        ]);
    }


  public function index(Request $request)
{
    $perPage = $request->input('per_page', 10);
    $search = $request->input('search');

    $query = Category::where('action', '0');

    // Add Search Logic
    if ($search) {
        $query->where('name', 'LIKE', "%{$search}%");
    }

    // Order by newest first usually looks better in Data Tables
    $categories = $query->orderBy('id', 'desc')->paginate($perPage);

    return response()->json([
        'status' => true,
        'data' => $categories 
    ]);
}

      public function show($id)
    {
        $category = Category::where('action', '0')->find($id);

        if (!$category) {
            return response()->json(['status' => false, 'message' => 'Category not found'], 404);
        }

        return response()->json(['status' => true, 'category' => $category]);
    }

     public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_type' => 'required',
            'category_name' => [
                'required', 'max:255',
                Rule::unique('categories', 'name')->where(fn ($q) => $q->where('action', 0)),
            ],
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        $imgPath = null;

        if ($request->hasFile('img_path')) {
            $imgPath = $request->file('img_path')->store('categories', 'public');
        }

        $category = Category::create([
            'type' => $request->category_type,
            'name' => $request->category_name,
            'img_path' => $imgPath,
            'action' => '0'
        ]);

        return response()->json(['status' => true, 'message' => 'Category added', 'category' => $category]);
    }

     public function update(Request $request, $id)
    {
        $category = Category::where('action', 0)->find($id);

        if (!$category) {
            return response()->json(['status' => false, 'message' => 'Category not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_type' => 'required',
            'category_name' => [
                'required', 'max:255',
                Rule::unique('categories', 'name')
                    ->ignore($id)
                    ->where(fn ($q) => $q->where('action', 0)),
            ],
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('img_path')) {
            if ($category->img_path) {
                Storage::delete('public/' . $category->img_path);
            }
            $category->img_path = $request->file('img_path')->store('categories', 'public');
        }

        $category->update([
            'type' => $request->category_type,
            'name' => $request->category_name,
        ]);

        return response()->json(['status' => true, 'message' => 'Category updated', 'category' => $category]);
    }

    public function destroy($id)
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['status' => false, 'message' => 'Category not found'], 404);
        }

        $category->action = '1';
        $category->save();

        return response()->json(['status' => true, 'message' => 'Category deleted']);
    }
    
}
