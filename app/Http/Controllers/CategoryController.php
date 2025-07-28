<?php

namespace App\Http\Controllers;
use Illuminate\Validation\Rule;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Storage;
use Validator;

class CategoryController extends Controller
{
    // Updated Route Definitions
    public function store(Request $request)
    {
        // dd($request);
        // Validate the input
        $validator = Validator::make($request->all(), [

            'category_type' => 'required',
            'category_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')->where(function ($query) {
                    $query->where('action', 0); // Add the condition for action = 0
                }),
            ],
            'img_path' => 'nullable|image|mimes:png|max:2048',
        ]);

        if ($validator->fails()) {
            // dd($validator);
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $imgPath = null;
        if ($request->hasFile('img_path')) {
            $imgPath = $request->file('img_path')->store('categories', 'public');
        }

        Category::create([
            'type' => $request->category_type,
            'name' => $request->category_name,
            'action' => $request->input('action', '0'),
            'img_path' => $imgPath,
        ]);

        return redirect()->back()->with('success', 'Category added successfully.');
    }

    public function index()
    {
        $categories = Category::where('action', '0')->get();
        return view('admin.category', compact('categories'));
    }

    public function edit($id)
    {
        // Retrieve the category by its ID where action is 0
        $category = Category::where('action', '0')->find($id);

        // Check if the category exists
        if (!$category) {
            return redirect()->route('categories.index')->with('error', 'Category not found or already deleted.');
        }

        // dd($category);
        return view('admin.editCategory', compact('category'));
    }


    public function update(Request $request, Category $category, $id)
    {


        $request->validate([
            'category_type' => 'required',
            'name' => 'required|string|max:255',
            'img_path' => 'nullable|image|mimes:png|max:2048',
        ]);

        $category = Category::where('action', '0')->find($id);


        if ($request->hasFile('img_path')) {
            if ($category->img_path) {
                Storage::delete('public/' . $category->img_path);
            }
            $path = $request->file('img_path')->store('categories', 'public');
            $category->img_path = $path;
        }


        $category->update([
            'type' => $request->category_type,
            'name' => $request->name,
            'img_path' => $category->img_path,
        ]);

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy($id)
    {
        // Find the category by ID
        $category = Category::find($id);

        if (!$category) {
            return redirect()->route('categories.index')->with('error', 'Category not found.');
        }

        // Set the category's action to '1' (mark as inactive/deleted)
        $category->action = '1';
        $category->save();  // Save the updated model

        return redirect()->route('categories.index')->with('success', 'Category updated successfully.');
    }


    public function getSubcategory(Request $request)
    {
        // Ensure the category_id is passed
        $categoryId = $request->category_id;

        // Retrieve subcategories for the selected category
        $subcategories = Subcategory::where('category_id', $categoryId)->get();

        // Return the subcategories as JSON
        return response()->json($subcategories);
    }
}
