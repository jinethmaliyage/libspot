{{-- Shared fields for the Add and Edit seat forms --}}

<div>
    <x-input-label for="zone_id" value="Zone" />
    <select id="zone_id" name="zone_id" required
        class="mt-1 block min-h-[54px] w-full rounded-xl border-0 bg-slate-100 px-4 text-lg text-navy focus:ring-2 focus:ring-navy">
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
    <p class="mt-2 text-slate-500">For example Q-01. Letters are saved in capitals.</p>
    <x-input-error :messages="$errors->get('code')" class="mt-2" />
</div>

<div class="flex items-center gap-3">
    {{-- Hidden 0 is sent when the box is unticked --}}
    <input type="hidden" name="is_active" value="0">
    <input id="is_active" name="is_active" type="checkbox" value="1"
        class="h-6 w-6 rounded-md border-2 border-slate-400 text-navy focus:ring-navy"
        @checked(old('is_active', $seat->is_active ?? true))>
    <label for="is_active" class="font-medium text-navy">Switched on (students can book it)</label>
</div>
