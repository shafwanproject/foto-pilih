<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $project->title }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6 text-sm space-y-2">
                <p><span class="text-gray-500">Klien:</span> {{ $project->client->name }}</p>
                <p><span class="text-gray-500">Paket:</span> {{ $project->package?->name ?? '-' }}</p>
                <p><span class="text-gray-500">Status:</span> {{ $project->status->label() }}</p>
                <p><span class="text-gray-500">Kuota:</span> {{ $project->selections_count }}/{{ $project->edit_quota }} dipilih</p>
                <p><span class="text-gray-500">Jumlah foto:</span> {{ $project->photos_count }}</p>
                @if ($project->submitted_at)
                    <p><span class="text-gray-500">Dikirim klien:</span> {{ $project->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                @endif
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 text-sm">
                <p class="text-gray-500 mb-2">Link untuk klien</p>
                <input type="text" readonly value="{{ $galleryUrl }}"
                       class="w-full rounded border-gray-300 text-sm" onclick="this.select()">

                @if ($waUrl)
                    <a href="{{ $waUrl }}" target="_blank"
                       class="mt-3 inline-block rounded bg-green-600 px-4 py-2 text-white">Kirim via WhatsApp</a>
                @else
                    <p class="mt-3 text-gray-500">Nomor WhatsApp klien belum diisi.</p>
                @endif
            </div>

            {{-- Daftar pilihan klien --}}
            @if ($selectedPhotos->isNotEmpty())
                <div class="bg-white shadow sm:rounded-lg p-6 text-sm"
                     x-data="{
                         names: @js($selectedPhotos->map(fn ($s) => $s->photo->file_name)->implode("\n")),
                         copied: false,
                         async copy() {
                             await navigator.clipboard.writeText(this.names);
                             this.copied = true;
                             setTimeout(() => this.copied = false, 2000);
                         }
                     }">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <p class="font-semibold">
                            Pilihan klien ({{ $selectedPhotos->count() }} foto)
                            @if ($project->status === \App\Enums\ProjectStatus::WaitingSelection)
                                <span class="ml-1 font-normal text-yellow-700">draft, belum dikirim</span>
                            @endif
                        </p>
                        <div class="flex gap-2">
                            <button type="button" @click="copy()"
                                    class="rounded border px-3 py-1.5">
                                <span x-show="!copied">Salin nama file</span>
                                <span x-show="copied">Tersalin ✓</span>
                            </button>
                            <a href="{{ route('projects.export-csv', $project) }}"
                               class="rounded border px-3 py-1.5">Unduh CSV</a>
                        </div>
                    </div>

                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b text-gray-500">
                                <th class="py-2 w-12">No</th>
                                <th class="w-20">Foto</th>
                                <th>Nama file</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedPhotos as $i => $selection)
                            <td class="py-2">{{ $i + 1 }}</td>
                                                                <td class="py-1">
                                                                    @if ($selection->photo->drive_file_id)
                                                                        <img src="{{ route('gallery.thumb', [$project->share_token, $selection->photo]) }}"
                                                                            alt="" loading="lazy" onerror="this.remove()"
                                                                            class="h-14 w-14 rounded object-cover">
                                                                    @endif
                                                                </td>
                                    <td>{{ $selection->photo->file_name }}</td>
                                    <td class="text-gray-500">{{ $selection->note ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($project->status === \App\Enums\ProjectStatus::Submitted)
                <form method="POST" action="{{ route('projects.unlock', $project) }}"
                      onsubmit="return confirm('Buka kunci? Klien bisa mengubah pilihan lagi.')">
                    @csrf
                    <x-secondary-button type="submit">Buka kunci pilihan</x-secondary-button>
                </form>
            @endif
                        {{-- Hasil edit --}}
            @if (in_array($project->status, [\App\Enums\ProjectStatus::Submitted, \App\Enums\ProjectStatus::Editing, \App\Enums\ProjectStatus::Done], true))
                @php $deliverables = $project->deliverables()->orderBy('file_name')->get(); @endphp

                <div class="bg-white shadow sm:rounded-lg p-6 text-sm">
                    <p class="font-semibold mb-2">Hasil edit</p>

                    @if ($project->status === \App\Enums\ProjectStatus::Done)
                        <p class="text-green-700">
                            Selesai. Klien bisa mengunduh {{ $deliverables->count() }} foto hasil edit dari link galerinya.
                        </p>

                        @php
                            $doneWaUrl = $project->client->whatsappUrl(
                                "Halo {$project->client->name}, hasil edit foto \"{$project->title}\" sudah siap. Buka link galeri yang sama untuk mengunduhnya: {$galleryUrl}"
                            );
                        @endphp

                        @if ($doneWaUrl)
                            <a href="{{ $doneWaUrl }}" target="_blank"
                               class="mt-3 inline-block rounded bg-green-600 px-4 py-2 text-white">
                                Kabari klien via WhatsApp
                            </a>
                        @else
                            <p class="mt-3 text-gray-500">Nomor WhatsApp klien belum diisi, jadi kabari klien lewat cara lain.</p>
                        @endif
                    @else
                        @if (auth()->user()->hasDriveConnected())
                            <p class="mb-3 text-gray-500">
                                Taruh foto yang sudah diedit di satu folder Drive, lalu tempel link folder itu di sini.
                                Status proyek berubah jadi "Sedang diedit".
                            </p>

                            <form method="POST" action="{{ route('projects.import-results', $project) }}"
                                  class="flex flex-col gap-2 sm:flex-row">
                                @csrf
                                <input type="text" name="result_folder" value="{{ old('result_folder') }}"
                                       placeholder="https://drive.google.com/drive/folders/..."
                                       class="flex-1 rounded border-gray-300 text-sm" required>
                                <x-primary-button>Impor hasil edit</x-primary-button>
                            </form>
                            <x-input-error :messages="$errors->get('result_folder')" class="mt-2" />
                        @else
                            <p class="text-gray-500">
                                Google Drive belum terhubung.
                                <a href="{{ route('dashboard') }}" class="underline">Hubungkan di Dashboard</a>.
                            </p>
                        @endif

                        @if ($deliverables->isNotEmpty())
                            <div class="mt-4 border-t pt-4">
                                <p>{{ $deliverables->count() }} foto hasil edit sudah diimpor.</p>

                                <form method="POST" action="{{ route('projects.finish', $project) }}" class="mt-3"
                                      onsubmit="return confirm('Tandai selesai? Klien langsung bisa mengunduh hasil edit.')">
                                    @csrf
                                    <button class="rounded bg-green-600 px-4 py-2 text-white">Tandai selesai</button>
                                </form>
                            </div>
                        @endif
                    @endif
                </div>
            @endif
                        {{-- Impor foto dari Google Drive --}}
            <div class="bg-white shadow sm:rounded-lg p-6 text-sm">
                <p class="font-semibold mb-2">Foto dari Google Drive</p>

                @if (auth()->user()->hasDriveConnected())
                    @if ($project->drive_folder_id)
                        <p class="mb-3 text-gray-500">
                            Folder sudah terhubung. Tempel link folder lagi untuk mengimpor foto yang baru ditambahkan.
                        </p>
                    @else
                        <p class="mb-3 text-gray-500">
                            Buka folder foto di Google Drive, klik kanan, pilih <em>Bagikan &gt; Salin link</em>, lalu tempel di sini.
                            Foto tetap berada di Drive-mu dan tidak dibuat publik.
                        </p>
                    @endif

                    <form method="POST" action="{{ route('projects.import-drive', $project) }}" class="flex flex-col gap-2 sm:flex-row">
                        @csrf
                        <input type="text" name="folder" value="{{ old('folder') }}"
                               placeholder="https://drive.google.com/drive/folders/..."
                               class="flex-1 rounded border-gray-300 text-sm" required>
                        <x-primary-button>Impor foto</x-primary-button>
                    </form>
                    <x-input-error :messages="$errors->get('folder')" class="mt-2" />
                @else
                    <p class="text-gray-500">
                        Google Drive belum terhubung.
                        <a href="{{ route('dashboard') }}" class="underline">Hubungkan di Dashboard</a>.
                    </p>
                @endif
            </div>

            @if ($project->photos_count === 0)
                <form method="POST" action="{{ route('projects.dummy-photos', $project) }}">
                    @csrf
                    <x-secondary-button type="submit">Isi 40 foto dummy</x-secondary-button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>