<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StudioController extends Controller
{
    public function edit(Request $request)
    {
        return view('studio.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(
            [
                'studio_name' => ['nullable', 'string', 'max:60'],
                'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ],
            ['brand_color.regex' => 'Warna tidak valid.'],
        );

        $request->user()->forceFill([
            'studio_name' => $data['studio_name'] ?? null,
            'brand_color' => strtolower($data['brand_color']),
        ])->save();

        return redirect()->route('studio.edit')->with('status', 'Tampilan studio disimpan.');
    }
}