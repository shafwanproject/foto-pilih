<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $project->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900">

<script>
    window.galleryInit = @js([
        'selected' => $selectedIds,
        'quota' => $project->edit_quota,
        'locked' => $project->isLocked(),
        'baseUrl' => url('/p/'.$project->share_token),
    ]);

    document.addEventListener('alpine:init', () => {
        Alpine.data('gallery', () => ({
            selected: window.galleryInit.selected.map(Number),
            quota: window.galleryInit.quota,
            locked: window.galleryInit.locked,
            busy: null,
            submitting: false,
            confirming: false,
            error: '',

            get count() { return this.selected.length },
            get percent() { return Math.min(100, (this.count / this.quota) * 100) },

            isSelected(id) { return this.selected.includes(id) },
            canPick(id) { return this.isSelected(id) || this.count < this.quota },

            csrf() { return document.querySelector('meta[name=csrf-token]').content },

            async toggle(id) {
                if (this.locked || this.busy) return;

                if (!this.canPick(id)) {
                    this.error = 'Kuota sudah penuh. Batalkan satu foto dulu.';
                    return;
                }

                this.busy = id;
                this.error = '';

                try {
                    const res = await fetch(`${window.galleryInit.baseUrl}/photos/${id}/toggle`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        this.error = data.message ?? 'Terjadi kesalahan, coba lagi.';
                        if (res.status === 423) this.locked = true;
                        return;
                    }

                    this.selected = data.selected_ids.map(Number);
                } catch (e) {
                    this.error = 'Koneksi bermasalah, coba lagi.';
                } finally {
                    this.busy = null;
                }
            },

            async submit() {
                if (this.submitting) return;
                this.submitting = true;
                this.error = '';

                try {
                    const res = await fetch(`${window.galleryInit.baseUrl}/submit`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        this.error = data.message ?? 'Terjadi kesalahan, coba lagi.';
                        this.confirming = false;
                        if (res.status === 423) this.locked = true;
                        return;
                    }

                    this.locked = true;
                    this.confirming = false;
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (e) {
                    this.error = 'Koneksi bermasalah, coba lagi.';
                    this.confirming = false;
                } finally {
                    this.submitting = false;
                }
            },
        }));
    });
</script>

<div x-data="gallery">
    {{-- Header menempel di atas --}}
    <header class="sticky top-0 z-10 border-b bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-5xl px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="truncate text-base font-semibold">{{ $project->title }}</h1>
                    <p class="text-xs text-gray-500">
                        Paket {{ $project->package?->name ?? '' }} · pilih hingga {{ $project->edit_quota }} foto
                    </p>
                </div>
                <div class="shrink-0 text-right">
                    <span class="text-xl font-bold" x-text="count"></span>
                    <span class="text-sm text-gray-500">/ {{ $project->edit_quota }}</span>
                </div>
            </div>

            <div class="mt-2 h-1.5 w-full overflow-hidden rounded bg-gray-200">
                <div class="h-full rounded transition-all duration-300"
                     :class="count >= quota ? 'bg-green-600' : 'bg-blue-600'"
                     :style="`width: ${percent}%`"></div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-2 pb-28 pt-3 sm:px-4">
        <div x-show="locked" class="mb-3 rounded bg-green-100 p-3 text-sm text-green-800">
            Pilihan terkirim, menunggu hasil edit dari fotografer. Pilihan tidak bisa diubah lagi.
            Kalau perlu mengganti, hubungi fotografer kamu.
        </div>

        <div x-show="error" x-transition class="mb-3 rounded bg-red-100 p-3 text-sm text-red-800" x-text="error"></div>

        @if ($photos->isEmpty())
            <p class="py-16 text-center text-gray-500">Foto belum tersedia. Hubungi fotografer kamu.</p>
        @else
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($photos as $photo)
                    <button type="button"
                            @click="toggle({{ $photo->id }})"
                            :disabled="locked"
                            class="relative aspect-square overflow-hidden rounded-lg bg-gradient-to-br from-gray-200 to-gray-300 text-left transition"
                            :class="{
                                'ring-4 ring-blue-600': isSelected({{ $photo->id }}),
                                'opacity-40': !canPick({{ $photo->id }}) && !locked,
                                'animate-pulse': busy === {{ $photo->id }},
                            }">
                                                <span class="absolute inset-0 flex items-center justify-center px-1 text-center text-xs text-gray-500">
                            {{ $photo->file_name }}
                        </span>

                        @if ($photo->drive_file_id)
                            <img src="{{ route('gallery.thumb', [$project->share_token, $photo]) }}"
                                 alt="{{ $photo->file_name }}"
                                 loading="lazy"
                                 onerror="this.remove()"
                                 class="absolute inset-0 h-full w-full object-cover">
                        @endif

                        <span x-show="isSelected({{ $photo->id }})"
                              class="absolute right-2 top-2 flex h-7 w-7 items-center justify-center rounded-full bg-blue-600 text-sm text-white">
                            ✓
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    </main>

    {{-- Bar bawah: tombol kirim --}}
    <div x-show="!locked" class="fixed inset-x-0 bottom-0 z-10 border-t bg-white p-3">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3">
            <p class="text-sm text-gray-600">
                <span class="font-semibold" x-text="count"></span> dari {{ $project->edit_quota }} foto dipilih
            </p>
            <button type="button"
                    @click="confirming = true"
                    :disabled="count === 0"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-300">
                Kirim Pilihan
            </button>
        </div>
    </div>

    {{-- Dialog konfirmasi --}}
    <div x-show="confirming" x-transition.opacity
         class="fixed inset-0 z-20 flex items-end justify-center bg-black/50 p-4 sm:items-center"
         @keydown.escape.window="confirming = false" style="display: none;">
        <div class="w-full max-w-sm rounded-xl bg-white p-5" @click.outside="confirming = false">
            <h2 class="text-lg font-semibold">Kirim pilihan?</h2>
            <p class="mt-2 text-sm text-gray-600">
                Kamu memilih <strong x-text="count"></strong> dari {{ $project->edit_quota }} foto.
                Setelah dikirim, pilihan <strong>tidak bisa diubah</strong>.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="confirming = false"
                        class="rounded-lg border px-4 py-2 text-sm">Periksa lagi</button>
                <button type="button" @click="submit()" :disabled="submitting"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-60">
                    <span x-show="!submitting">Ya, kirim</span>
                    <span x-show="submitting">Mengirim...</span>
                </button>
            </div>
        </div>
    </div>
</div>

</body>
</html>