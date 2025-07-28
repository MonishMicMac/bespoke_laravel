<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\Request;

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
}
