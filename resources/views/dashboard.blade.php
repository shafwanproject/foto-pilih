<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="rounded bg-red-100 p-3 text-red-800">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6 text-sm">
                <p class="font-semibold mb-2">Google Drive</p>

                @if (auth()->user()->hasDriveConnected())
                    <p class="text-gray-700">
                        Terhubung sebagai <strong>{{ auth()->user()->google_email }}</strong>
                    </p>

                    <form method="POST" action="{{ route('google.disconnect') }}" class="mt-3"
                          onsubmit="return confirm('Putuskan koneksi Google Drive?')">
                        @csrf
                        <x-secondary-button type="submit">Putuskan koneksi</x-secondary-button>
                    </form>
                @else
                    <p class="text-gray-500 mb-3">
                        Hubungkan Google Drive supaya aplikasi bisa membaca folder foto hasil jepretanmu.
                        Aplikasi hanya meminta izin baca.
                    </p>
                    <a href="{{ route('google.redirect') }}"
                       class="inline-block rounded bg-gray-800 px-4 py-2 text-white">Hubungkan Google Drive</a>
                @endif
            </div>

            <div class="flex gap-3 text-sm">
                <a href="{{ route('projects.index') }}" class="rounded border bg-white px-4 py-2">Proyek</a>
                <a href="{{ route('packages.index') }}" class="rounded border bg-white px-4 py-2">Paket</a>
            </div>
        </div>
    </div>
</x-app-layout>