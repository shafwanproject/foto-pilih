<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
            <a href="{{ route('projects.create') }}"
               class="rounded bg-gray-800 px-4 py-2 text-sm text-white">+ Proyek baru</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="rounded bg-red-100 p-3 text-red-800">{{ session('error') }}</div>
            @endif

            @unless ($hasPackages)
                <div class="rounded bg-yellow-100 p-4 text-sm text-yellow-800">
                    Kamu belum punya paket.
                    <a href="{{ route('packages.create') }}" class="underline">Buat paket dulu</a>
                    (misalnya Basic 15 foto), karena paket dibutuhkan untuk membuat proyek.
                </div>
            @endunless

            {{-- Hitungan per status --}}
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-2xl font-bold">{{ $counts['waiting_selection'] }}</p>
                    <p class="text-xs text-gray-500">Menunggu pilihan</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-2xl font-bold text-blue-700">{{ $counts['submitted'] }}</p>
                    <p class="text-xs text-gray-500">Sudah dipilih</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-2xl font-bold text-purple-700">{{ $counts['editing'] }}</p>
                    <p class="text-xs text-gray-500">Sedang diedit</p>
                </div>
                <div class="rounded-lg bg-white p-4 shadow">
                    <p class="text-2xl font-bold text-green-700">{{ $counts['done'] }}</p>
                    <p class="text-xs text-gray-500">Selesai</p>
                </div>
            </div>

            {{-- Perlu tindakan --}}
            <div class="rounded-lg bg-white p-6 shadow text-sm">
                <p class="mb-1 font-semibold">Perlu tindakan</p>
                <p class="mb-3 text-gray-500">Klien sudah mengirim pilihan, tinggal diedit dan dikirim balik.</p>

                @forelse ($attention as $project)
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex items-center justify-between gap-3 border-b py-3 last:border-0 hover:bg-gray-50">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $project->title }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $project->client->name }}
                                · {{ $project->selections_count }} foto dipilih
                                @if ($project->submitted_at)
                                    · dikirim {{ $project->submitted_at->locale('id')->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                        <x-status-badge :status="$project->status" />
                    </a>
                @empty
                    <p class="py-2 text-gray-500">Tidak ada proyek yang menunggu tindakan.</p>
                @endforelse
            </div>

            {{-- Proyek terbaru --}}
            <div class="rounded-lg bg-white p-6 shadow text-sm">
                <div class="mb-3 flex items-center justify-between">
                    <p class="font-semibold">Proyek terbaru</p>
                    <a href="{{ route('projects.index') }}" class="text-blue-600">Lihat semua</a>
                </div>

                @forelse ($recent as $project)
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex items-center justify-between gap-3 border-b py-3 last:border-0 hover:bg-gray-50">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $project->title }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $project->client->name }}
                                · {{ $project->selections_count }}/{{ $project->edit_quota }} dipilih
                            </p>
                        </div>
                        <x-status-badge :status="$project->status" />
                    </a>
                @empty
                    <p class="py-2 text-gray-500">Belum ada proyek. Klik "+ Proyek baru" untuk memulai.</p>
                @endforelse
            </div>

            {{-- Tampilan studio --}}
            <div class="rounded-lg bg-white p-6 shadow text-sm">
                <p class="font-semibold mb-1">Tampilan galeri klien</p>
                <p class="mb-3 text-gray-500">
                    Atur nama studio dan warna aksen yang tampil di halaman galeri yang dibuka klien.
                </p>
                <a href="{{ route('studio.edit') }}"
                   class="inline-block rounded bg-gray-800 px-4 py-2 text-white">Atur tampilan studio</a>
            </div>
            
            {{-- Google Drive --}}
            <div class="rounded-lg bg-white p-6 shadow text-sm">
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
        </div>
    </div>
</x-app-layout>