{{-- Shared fields for the Add and Edit zone forms --}}

<div>
    <x-input-label for="name" value="Zone name" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
        :value="old('name', $zone->name ?? '')" required autofocus />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" value="Description (optional)" />
    <x-text-input id="description" name="description" type="text" class="mt-1 block w-full"
        :value="old('description', $zone->description ?? '')" />
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>