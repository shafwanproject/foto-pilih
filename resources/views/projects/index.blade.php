<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Proyek</h2>
            <a href="{{ route('projects.create') }}"
               class="rounded bg-gray-800 px-4 py-2 text-sm text-white">+ Proyek baru</a>
        </div>
    </x-slot>

    @php
        // Kunci kosong ('') mewakili "Semua". Di PHP, kunci null otomatis berubah menjadi '',
        // jadi perbandingannya harus memakai '' juga.
        $tabs = [
            '' => 'Semua',
            'waiting_selection' => 'Menunggu pilihan',
            'submitted' => 'Sudah dipilih',
            'editing' => 'Sedang diedit',
            'done' => 'Selesai',
        ];
    @endphp

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            {{-- Filter status --}}
            <div class="flex gap-2 overflow-x-auto px-4 sm:px-0">
                @foreach ($tabs as $value => $label)
                    @php
                        $value = (string) $value;
                        $active = ($filter ?? '') === $value;
                        $total = $value === '' ? $counts->sum() : ($counts[$value] ?? 0);
                    @endphp

                    <a href="{{ $value === '' ? route('projects.index') : route('projects.index', ['status' => $value]) }}"
                       class="whitespace-nowrap rounded-full border px-3 py-1.5 text-sm {{ $active ? 'border-gray-800 bg-gray-800 text-white' : 'bg-white text-gray-700' }}">
                        {{ $label }} ({{ $total }})
                    </a>
                @endforeach
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 text-sm">
                @forelse ($projects as $project)
                    <a href="{{ route('projects.show', $project) }}"
                       class="flex items-center justify-between gap-3 border-b py-3 last:border-0 hover:bg-gray-50">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $project->title }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $project->client->name }}
                                · {{ $project->selections_count }}/{{ $project->edit_quota }} dipilih
                                · dibuat {{ $project->created_at->locale('id')->diffForHumans() }}
                            </p>
                        </div>
                        <x-status-badge :status="$project->status" />
                    </a>
                @empty
                    <p class="py-4 text-gray-500">
                        @if ($filter)
                            Tidak ada proyek dengan status ini.
                            <a href="{{ route('projects.index') }}" class="underline">Lihat semua proyek</a>.
                        @else
                            Belum ada proyek. Klik "+ Proyek baru" untuk memulai.
                        @endif
                    </p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>