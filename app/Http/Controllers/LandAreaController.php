<?php

namespace App\Http\Controllers;

use App\Models\LandArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandAreaController extends Controller
{
    public function create(): View
    {
        return view('land_areas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'polygon_coordinates' => ['required', 'json'],
        ]);

        $coordinates = json_decode($validated['polygon_coordinates'], true);

        if (! is_array($coordinates) || count($coordinates) < 3) {
            return back()
                ->withErrors([
                    'polygon_coordinates' => 'Poligon lahan minimal terdiri dari 3 titik koordinat.',
                ])
                ->withInput();
        }

        LandArea::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'polygon_coordinates' => $coordinates,
        ]);

        return redirect()
            ->route('land-areas.create')
            ->with('success', 'Batas lahan berhasil disimpan.');
    }
}
