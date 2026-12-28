<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RecipientController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->recipients()->latest()->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:100',
            'relationship' => 'nullable|string|max:50',
            'meter_number' => 'nullable|string|max:30',
            'language' => 'nullable|string|max:30',
        ]);

        return response()->json($request->user()->recipients()->create($data), 201);
    }
}
