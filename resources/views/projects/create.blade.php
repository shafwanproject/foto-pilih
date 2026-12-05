<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Proyek baru</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            @if ($packages->isEmpty())
                <div class="rounded bg-yellow-100 p-4 text-yellow-800">
                    Kamu belum punya paket.
                    <a href="{{ route('packages.create') }}" class="underline">Buat paket dulu</a>.
                </div>
            @else
                <form method="POST" action="{{ route('projects.store') }}" class="bg-white shadow sm:rounded-lg p-6">
                    @csrf

                    <div>
                        <x-input-label for="title" value="Judul proyek (misal: Wisuda Budi)" />
                        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                            :value="old('title')" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="client_name" value="Nama klien" />
                        <x-text-input id="client_name" name="client_name" type="text" class="mt-1 block w-full"
                            :value="old('client_name')" required />
                        <x-input-error :messages="$errors->get('client_name')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="whatsapp" value="Nomor WhatsApp klien" />
                        <x-text-input id="whatsapp" name="whatsapp" type="text" class="mt-1 block w-full"
                            placeholder="08123456789" :value="old('whatsapp')" />
                        <x-input-error :messages="$errors->get('whatsapp')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="package_id" value="Paket" />
                        <select id="package_id" name="package_id"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
                            @foreach ($packages as $package)
                                <option value="{{ $package->id }}" @selected(old('package_id') == $package->id)>
                                    {{ $package->name }} ({{ $package->edit_quota }} foto)
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('package_id')" class="mt-2" />
                    </div>

                    <div class="mt-6">
                        <x-primary-button>Buat proyek</x-primary-button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>