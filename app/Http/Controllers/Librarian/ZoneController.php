<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ZoneController extends Controller
{
    /**
     * List all zones, with how many seats each one has.
     */
    public function index()
    {
        $zones = Zone::withCount('seats')->orderBy('name')->get();

        return view('librarian.zones.index', compact('zones'));
    }

    /**
     * Show the "Add zone" form.
     */
    public function create()
    {
        return view('librarian.zones.create');
    }

    /**
     * Save a new zone.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:zones,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Zone::create($validated);

        return redirect()
            ->route('librarian.zones.index')
            ->with('success', 'Zone created successfully.');
    }

    /**
     * Show the "Edit zone" form.
     */
    public function edit(Zone $zone)
    {
        return view('librarian.zones.edit', compact('zone'));
    }

    /**
     * Save changes to a zone.
     */
    public function update(Request $request, Zone $zone)
    {
        $validated = $request->validate([
            // unique, but ignore this zone's own name
            'name' => ['required', 'string', 'max:100', Rule::unique('zones', 'name')->ignore($zone->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $zone->update($validated);

        return redirect()
            ->route('librarian.zones.index')
            ->with('success', 'Zone updated successfully.');
    }

    /**
     * Delete a zone, but only if it has no seats.
     */
    public function destroy(Zone $zone)
    {
        if ($zone->seats()->exists()) {
            return redirect()
                ->route('librarian.zones.index')
                ->with('error', 'This zone still has seats. Remove or move its seats first.');
        }

        $zone->delete();

        return redirect()
            ->route('librarian.zones.index')
            ->with('success', 'Zone deleted successfully.');
    }
}