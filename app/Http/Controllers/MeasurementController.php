<?php

namespace App\Http\Controllers;

use App\Models\Measurement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MeasurementController extends Controller
{
    public function index()
    {
        return view('measurement.measurement');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:1,2,3',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('measurements', 'name')->where(function ($query) use ($request) {
                    $query->where('type', $request->type)->where('action', 0);
                }),
            ],
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $imgPath = null;
        if ($request->hasFile('img_path')) {
            $imgPath = $request->file('img_path')->store('measurements', 'public');
        }

        $measurement = Measurement::create([
            'type' => $request->type,
            'name' => $request->name,
            'img_path' => $imgPath,
            'action' => 0,
        ]);

        return response()->json(['message' => 'Measurement added successfully.', 'measurement' => $measurement], 200);
    }

    public function edit($id)
    {
        $measurement = Measurement::where('action', '0')->findOrFail($id);
        return view('measurement.editMeasurement', compact('measurement'));
    }

    public function update(Request $request, $id)
    {
        $measurement = Measurement::where('action', '0')->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'type' => 'required|in:1,2,3',
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('measurements', 'name')->where(function ($query) use ($request) {
                    $query->where('type', $request->type)->where('action', 0);
                })->ignore($measurement->id),
            ],
            'img_path' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->hasFile('img_path')) {
            if ($measurement->img_path) {
                Storage::delete('public/' . $measurement->img_path);
            }
            $measurement->img_path = $request->file('img_path')->store('measurements', 'public');
        }

        $measurement->update([
            'type' => $request->type,
            'name' => $request->name,
            'img_path' => $measurement->img_path,
        ]);

        return response()->json(['message' => 'Measurement updated successfully.', 'measurement' => $measurement], 200);
    }

    public function destroy($id)
    {
        $measurement = Measurement::where('action', '0')->findOrFail($id);
        $measurement->action = 1;
        $measurement->save();

        return response()->json(['message' => 'Measurement deleted successfully.'], 200);
    }

    public function data(Request $request)
    {
        $query = Measurement::where('action', '0');

        if ($request->has('search') && !empty($request->search['value'])) {
            $query->where('name', 'like', '%' . $request->search['value'] . '%');
        }

        if ($request->has('order')) {
            $column = $request->columns[$request->order[0]['column']]['data'];
            $direction = $request->order[0]['dir'];
            if ($column == 'type' || $column == 'name') {
                $query->orderBy($column, $direction);
            }
        }

        $measurements = $query->get();
        $sno = $request->start ?? 0;

        $data = $measurements->map(function ($measurement) use (&$sno) {
            $sno++;
            return [
                'id' => $sno,
                'type' => $measurement->type,
                'name' => $measurement->name,
                'img_path' => $measurement->img_path ? asset('storage/' . $measurement->img_path) : null,
                'actions' => '
                    <a href="' . route('measurements.edit', $measurement) . '" class="btn btn-primary">
                        <img src="http://3.7.112.78/bespoke/public/editDelete/edit.png" style="width: 20px; height: 20px; filter: invert(1);">
                    </a>
                    <button type="button" class="btn btn-primary delete-btn" data-id="' . $measurement->id . '">
                        <img src="http://3.7.112.78/bespoke/public/editDelete/trash.png" style="width: 20px; height: 20px; filter: invert(1);">
                    </button>'
            ];
        });

        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => Measurement::where('action', '0')->count(),
            'recordsFiltered' => $query->count(),
            'data' => $data
        ]);
    }
}
?>