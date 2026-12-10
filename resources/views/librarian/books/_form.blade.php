{{-- Shared fields for the Add and Edit book forms --}}

<div>
    <x-input-label for="title" value="Title" />
    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
        :value="old('title', $book->title ?? '')" required autofocus />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

<div>
    <x-input-label for="author" value="Author" />
    <x-text-input id="author" name="author" type="text" class="mt-1 block w-full"
        :value="old('author', $book->author ?? '')" required />
    <x-input-error :messages="$errors->get('author')" class="mt-2" />
</div>

<div class="grid gap-6 sm:grid-cols-2">
    <div>
        <x-input-label for="isbn" value="ISBN (optional)" />
        <x-text-input id="isbn" name="isbn" type="text" class="mt-1 block w-full"
            :value="old('isbn', $book->isbn ?? '')" />
        <x-input-error :messages="$errors->get('isbn')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="category" value="Category (optional)" />
        <x-text-input id="category" name="category" type="text" class="mt-1 block w-full"
            :value="old('category', $book->category ?? '')" />
        <x-input-error :messages="$errors->get('category')" class="mt-2" />
    </div>
</div>

<div class="sm:w-1/2">
    <x-input-label for="total_copies" value="Number of copies" />
    <x-text-input id="total_copies" name="total_copies" type="number" min="1" max="999" class="mt-1 block w-full"
        :value="old('total_copies', $book->total_copies ?? 1)" required />
    <x-input-error :messages="$errors->get('total_copies')" class="mt-2" />
</div>