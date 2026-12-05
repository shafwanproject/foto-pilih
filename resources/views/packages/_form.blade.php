@csrf

<div>
    <x-input-label for="name" value="Nama paket" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
        :value="old('name', $package->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="edit_quota" value="Kuota foto edit" />
    <x-text-input id="edit_quota" name="edit_quota" type="number" min="1" class="mt-1 block w-full"
        :value="old('edit_quota', $package->edit_quota ?? '')" required />
    <x-input-error :messages="$errors->get('edit_quota')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="price" value="Harga (Rp)" />
    <x-text-input id="price" name="price" type="number" min="0" class="mt-1 block w-full"
        :value="old('price', $package->price ?? 0)" required />
    <x-input-error :messages="$errors->get('price')" class="mt-2" />
</div>

<div class="mt-6">
    <x-primary-button>Simpan</x-primary-button>
</div>