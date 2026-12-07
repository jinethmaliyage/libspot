{{-- Shared fields for the Add and Edit seat forms --}}

<div>
    <x-input-label for="zone_id" value="Zone" />
    <select id="zone_id" name="zone_id" required
        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        <option value="">Choose a zone</option>
        @foreach ($zones as $zone)
            <option value="{{ $zone->id }}" @selected(old('zone_id', $seat->zone_id ?? '') == $zone->id)>
                {{ $zone->name }}
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('zone_id')" class="mt-2" />
</div>

<div>
    <x-input-label for="code" value="Seat code" />
    <x-text-input id="code" name="code" type="text" class="mt-1 block w-full"
        :value="old('code', $seat->code ?? '')" required />
    <p class="text-sm text-gray-500 mt-1">For example Q-01. Letters are saved in capitals.</p>
    <x-input-error :messages="$errors->get('code')" class="mt-2" />
</div>

<div class="flex items-center gap-2">
    {{-- Hidden 0 is sent when the box is unticked --}}
    <input type="hidden" name="is_active" value="0">
    <input id="is_active" name="is_active" type="checkbox" value="1"
        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
        @checked(old('is_active', $seat->is_active ?? true))>
    <label for="is_active" class="text-sm text-gray-700">Seat is active (students can book it)</label>
</div>