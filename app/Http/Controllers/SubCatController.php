<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Measurement;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubCatController extends Controller
{
    public function index()
    {
        $categories = Category::where('action', '0')->get();
        $measurements = Measurement::where('action', '0')->get();
        return view('subCategory.index', compact('categories', 'measurements'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subcategories', 'name')->where(function ($query) use ($request) {
                    $query->where('category_id', $request->category_id)->where('action', 0);
                }),
            ],
            'category_type' => 'required|in:1,2,3,4',
            'category_id' => 'required|exists:categories,id',
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'measurement_ids' => 'array',
            'measurement_ids.*' => 'exists:measurements,id',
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
            'action' => 0,
        ]);

        $subcategory->measurements()->attach($request->measurement_ids ?? []);

        return response()->json(['message' => 'Subcategory added successfully.', 'subcategory' => $subcategory], 200);
    }

    public function edit($id)
    {
        $subcategory = Subcategory::with('measurements')->findOrFail($id);
        $categories = Category::where('action', '0')->get();
        $categorytypeunique = $categories->unique('type')->values();
        $measurements = Measurement::where('action', '0')->get();
        return view('subCategory.edit', compact('subcategory', 'categories', 'categorytypeunique', 'measurements'));
    }

    public function update(Request $request, $id)
    {
        $subcategory = Subcategory::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('subcategories', 'name')->where(function ($query) use ($request) {
                    $query->where('category_id', $request->category_id)->where('action', 0);
                })->ignore($subcategory->id),
            ],
            'category_type' => 'required|in:1,2,3,4',
            'category_id' => 'required|exists:categories,id',
            'img_path' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'measurement_ids' => 'array',
            'measurement_ids.*' => 'exists:measurements,id',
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

        $subcategory->measurements()->sync($request->measurement_ids ?? []);

        return response()->json(['message' => 'Subcategory updated successfully.', 'subcategory' => $subcategory], 200);
    }

    public function destroy($id)
    {
        $subcategory = Subcategory::findOrFail($id);
        $subcategory->action = 1;
        $subcategory->save();

        return response()->json(['message' => 'Subcategory deleted successfully.'], 200);
    }

    public function data(Request $request)
    {
        $query = Subcategory::with('category')->where('action', '0');

        if ($request->has('search') && !empty($request->search['value'])) {
            $query->where('name', 'like', '%' . $request->search['value'] . '%');
        }

        $subcategories = $query->get();
        $sno = $request->start ?? 0;

        $data = $subcategories->map(function ($subcategory) use (&$sno) {
            $sno++;
            $type = match ($subcategory->category->type) {
                1 => 'Mens Wear',
                2 => 'Women Wear',
                3 => 'Kids Wear',
                4 => 'Unisex Wear',
                default => 'N/A',
            };
            return [
                'id' => $sno,
                'category_type' => $type,
                'category' => $subcategory->category->name,
                'name' => $subcategory->name,
                'img_path' => $subcategory->img_path ? asset('storage/' . $subcategory->img_path) : null,
                'actions' => '
                    <a href="' . route('subcategories.edit', $subcategory) . '" class="btn btn-primary">
                        <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" style="width: 20px; height: 20px; filter: invert(1);">
                    </a>
                    <button type="button" class="btn btn-primary delete-btn" data-id="' . $subcategory->id . '">
                        <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" style="width: 20px; height: 20px; filter: invert(1);">
                    </button>'
            ];
        });

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => Subcategory::where('action', '0')->count(),
            'recordsFiltered' => $query->count(),
            'data' => $data
        ]);
    }

    // Existing subcategorylist method remains unchanged
   public function subcategorylist(Request $request)
    {
        $imagebaseurl = "http://3.7.112.78/bespoke/storage/app/public/";

        // Check if 'id' is provided in the request
        $query = Subcategory::select('id', 'name', 'category_type', 'category_id', 'img_path')
            ->where('action', '0');

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $subcategory = $query->get();

        // Check if subcategories are found
        if ($subcategory->isEmpty()) {
            return response()->json([
                'status' => 'false',
                'message' => 'No Subcategory Found',
                'data' => []
            ]);
        }

        // Append image URL to each subcategory
        $subcategory = $subcategory->map(function ($item) use ($imagebaseurl) {
            $item->img_path = $imagebaseurl . $item->img_path;
            return $item;
        });

        return response()->json([
            'status' => 'true',
            'message' => 'Data retrieved successfully.',
            'data' => $subcategory
        ]);
    }
}
?>