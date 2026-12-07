<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Models\Seat;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeatController extends Controller
{
    /**
     * List seats. The librarian can filter by zone.
     */
    public function index(Request $request)
    {
        $zones = Zone::orderBy('name')->get();

        $seats = Seat::with('zone')
            ->when($request->filled('zone'), function ($query) use ($request) {
                $query->where('zone_id', $request->zone);
            })
            ->orderBy('code')
            ->get();

        return view('librarian.seats.index', [
            'seats' => $seats,
            'zones' => $zones,
            'selectedZone' => $request->zone,
        ]);
    }

    /**
     * Show the "Add seat" form.
     */
    public function create()
    {
        $zones = Zone::orderBy('name')->get();

        return view('librarian.seats.create', compact('zones'));
    }

    /**
     * Save a new seat.
     */
    public function store(Request $request)
    {
        $this->cleanCode($request);

        $validated = $request->validate([
            'zone_id' => ['required', 'exists:zones,id'],
            'code' => ['required', 'string', 'max:20', 'unique:seats,code'],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        Seat::create($validated);

        return redirect()
            ->route('librarian.seats.index')
            ->with('success', 'Seat created successfully.');
    }

    /**
     * Show the "Edit seat" form.
     */
    public function edit(Seat $seat)
    {
        $zones = Zone::orderBy('name')->get();

        return view('librarian.seats.edit', compact('seat', 'zones'));
    }

    /**
     * Save changes to a seat.
     */
    public function update(Request $request, Seat $seat)
    {
        $this->cleanCode($request);

        $validated = $request->validate([
            'zone_id' => ['required', 'exists:zones,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('seats', 'code')->ignore($seat->id)],
            'is_active' => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $seat->update($validated);

        return redirect()
            ->route('librarian.seats.index')
            ->with('success', 'Seat updated successfully.');
    }

    /**
     * Switch a seat on or off.
     */
    public function toggle(Seat $seat)
    {
        $seat->update(['is_active' => ! $seat->is_active]);

        $status = $seat->is_active ? 'enabled' : 'disabled';

        return back()->with('success', "Seat {$seat->code} {$status}.");
    }

    /**
     * Tidy the seat code before checking it, so "q-01 " becomes "Q-01".
     * This stops near-duplicates like "q-01" and "Q-01".
     */
    private function cleanCode(Request $request): void
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);
    }
}