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

@php
    $deliverables = $project->status === \App\Enums\ProjectStatus::Done
        ? $project->deliverables()->orderBy('file_name')->get()
        : collect();
@endphp

<script>
    window.galleryInit = @js([
        'selected' => $selectedIds,
        'notes' => $notes,
        'photos' => $photos->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->file_name,
            'img' => (bool) $p->drive_file_id,
        ])->values(),
        'deliverables' => $deliverables->pluck('id')->values(),
        'quota' => $project->edit_quota,
        'locked' => $project->isLocked(),
        'baseUrl' => url('/p/'.$project->share_token),
    ]);

    document.addEventListener('alpine:init', () => {
        Alpine.data('gallery', () => {
            const cfg = window.galleryInit;

            return {
                photos: cfg.photos,
                selected: cfg.selected.map(Number),
                notes: Array.isArray(cfg.notes) ? {} : Object.assign({}, cfg.notes),
                quota: cfg.quota,
                locked: cfg.locked,
                busy: null,
                submitting: false,
                confirming: false,
                error: '',

                // Tampilan besar
                viewing: false,
                index: 0,
                imgLoaded: false,
                imgError: false,
                touchX: 0,

                // Catatan
                noteDraft: '',
                noteStatus: '',
                noteTimer: null,
                pending: null,

                // Unduhan hasil edit
                deliverableIds: (cfg.deliverables ?? []).map(Number),
                downloaded: [],
                downloading: {},
                zipBusy: false,
                zipStarted: false,

                init() {
                    this.downloaded = this.loadDownloaded();
                },

                get count() { return this.selected.length },
                get percent() { return Math.min(100, (this.count / this.quota) * 100) },
                get current() { return this.photos[this.index] ?? null },
                get downloadedCount() {
                    return this.deliverableIds.filter((id) => this.downloaded.includes(id)).length;
                },

                isSelected(id) { return this.selected.includes(id) },
                canPick(id) { return this.isSelected(id) || this.count < this.quota },
                csrf() { return document.querySelector('meta[name=csrf-token]').content },
                largeUrl(p) { return `${cfg.baseUrl}/photos/${p.id}/large` },

                // ---------- Unduhan ----------

                storageKey() { return `foto-pilih:downloaded:${cfg.baseUrl}`; },

                loadDownloaded() {
                    try {
                        const raw = localStorage.getItem(this.storageKey());
                        const list = raw ? JSON.parse(raw) : [];
                        return Array.isArray(list) ? list.map(Number) : [];
                    } catch (e) {
                        return [];
                    }
                },

                saveDownloaded() {
                    try {
                        localStorage.setItem(this.storageKey(), JSON.stringify(this.downloaded));
                    } catch (e) {
                        // Penyimpanan browser tidak tersedia, penanda hanya berlaku selama halaman terbuka
                    }
                },

                isDownloaded(id) { return this.downloaded.includes(id) },

                clickDownload(e, id) {
                    // Klik berulang dalam beberapa detik diabaikan
                    if (this.downloading[id]) {
                        e.preventDefault();
                        return;
                    }

                    this.downloading[id] = true;

                    if (!this.isDownloaded(id)) {
                        this.downloaded.push(id);
                        this.saveDownloaded();
                    }

                    setTimeout(() => { delete this.downloading[id]; }, 4000);
                },

                clickZip(e) {
                    if (this.zipBusy) {
                        e.preventDefault();
                        return;
                    }

                    this.zipBusy = true;
                    this.zipStarted = true;

                    setTimeout(() => { this.zipBusy = false; }, 30000);
                },

                // ---------- Tampilan besar ----------

                open(i) {
                    this.flushNote();
                    this.setIndex(i);
                    this.viewing = true;
                },

                close() {
                    this.flushNote();
                    this.viewing = false;
                },

                prev() {
                    this.flushNote();
                    this.setIndex(this.index - 1);
                },

                next() {
                    this.flushNote();
                    this.setIndex(this.index + 1);
                },

                setIndex(i) {
                    const total = this.photos.length;
                    this.index = (i + total) % total;
                    this.imgLoaded = false;
                    this.imgError = false;
                    this.noteStatus = '';
                    this.noteDraft = this.notes[this.current.id] ?? '';
                    this.preload();
                },

                preload() {
                    [this.index + 1, this.index - 1].forEach((i) => {
                        const p = this.photos[(i + this.photos.length) % this.photos.length];
                        if (p && p.img) new Image().src = this.largeUrl(p);
                    });
                },

                onKey(e) {
                    if (!this.viewing) return;
                    if (e.key === 'Escape') { this.close(); return; }
                    if (e.target.tagName === 'TEXTAREA') return;
                    if (e.key === 'ArrowLeft') this.prev();
                    if (e.key === 'ArrowRight') this.next();
                },

                swipe(e) {
                    const dx = e.changedTouches[0].clientX - this.touchX;
                    if (Math.abs(dx) < 50) return;
                    if (dx < 0) this.next(); else this.prev();
                },

                // ---------- Pilihan ----------

                async toggle(id) {
                    if (this.locked || this.busy) return;

                    if (!this.canPick(id)) {
                        this.error = 'Kuota sudah penuh. Batalkan satu foto dulu.';
                        return;
                    }

                    const deselecting = this.isSelected(id);

                    if (deselecting && this.notes[id]
                        && !confirm('Membatalkan pilihan ini juga menghapus catatannya. Lanjut?')) {
                        return;
                    }

                    if (deselecting && this.pending && this.pending.id === id) {
                        clearTimeout(this.noteTimer);
                        this.noteTimer = null;
                        this.pending = null;
                    }

                    this.busy = id;
                    this.error = '';

                    try {
                        const res = await fetch(`${cfg.baseUrl}/photos/${id}/toggle`, {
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

                        // Catatan ikut terhapus di server saat pilihan dibatalkan
                        Object.keys(this.notes).forEach((k) => {
                            if (!this.selected.includes(Number(k))) delete this.notes[k];
                        });

                        if (this.viewing && this.current && this.current.id === id && !this.isSelected(id)) {
                            this.noteDraft = '';
                            this.noteStatus = '';
                        }
                    } catch (e) {
                        this.error = 'Koneksi bermasalah, coba lagi.';
                    } finally {
                        this.busy = null;
                    }
                },

                // ---------- Catatan ----------

                queueNote() {
                    if (!this.current) return;
                    this.pending = { id: this.current.id, text: this.noteDraft };
                    this.noteStatus = 'saving';
                    clearTimeout(this.noteTimer);
                    this.noteTimer = setTimeout(() => this.flushNote(), 700);
                },

                async flushNote() {
                    clearTimeout(this.noteTimer);
                    this.noteTimer = null;

                    if (!this.pending) return;

                    const { id, text } = this.pending;
                    this.pending = null;

                    const stillHere = () => this.current && this.current.id === id;

                    try {
                        const res = await fetch(`${cfg.baseUrl}/photos/${id}/note`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': this.csrf(),
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ note: text }),
                        });
                        const data = await res.json();

                        if (!res.ok) {
                            this.error = data.message ?? 'Catatan gagal disimpan.';
                            if (stillHere()) this.noteStatus = 'error';
                            return;
                        }

                        if (data.note) this.notes[id] = data.note;
                        else delete this.notes[id];

                        if (stillHere()) this.noteStatus = 'saved';
                    } catch (e) {
                        if (stillHere()) this.noteStatus = 'error';
                    }
                },

                // ---------- Kirim pilihan ----------

                async submit() {
                    if (this.submitting) return;
                    this.submitting = true;
                    this.error = '';

                    try {
                        await this.flushNote();

                        const res = await fetch(`${cfg.baseUrl}/submit`, {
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
                        this.viewing = false;
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    } catch (e) {
                        this.error = 'Koneksi bermasalah, coba lagi.';
                        this.confirming = false;
                    } finally {
                        this.submitting = false;
                    }
                },
            };
        });
    });
</script>

<div x-data="gallery"
     @keydown.window="onKey($event)"
     x-effect="document.body.style.overflow = viewing ? 'hidden' : ''">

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
        @if ($project->status === \App\Enums\ProjectStatus::Done)
            <section class="mb-6">
                <div class="mb-3 rounded bg-green-100 p-3 text-sm text-green-800">
                    Hasil edit sudah siap. Unduh satu per satu di bawah tiap foto, atau sekaligus lewat tombol ZIP.
                </div>

                @if ($deliverables->count() > 1)
                    <a href="{{ route('delivery.download-all', $project->share_token) }}"
                       @click="clickZip($event)"
                       :aria-disabled="zipBusy"
                       class="mb-2 block rounded-lg px-4 py-3 text-center text-sm font-semibold text-white"
                       :class="zipBusy ? 'cursor-not-allowed bg-gray-400' : 'bg-blue-600'">
                        <span x-text="zipBusy
                            ? 'Unduhan dimulai, cek folder Unduhan'
                            : (zipStarted ? 'Unduh lagi (ZIP)' : 'Unduh semua (ZIP)')"></span>
                    </a>
                    <p class="mb-3 text-xs text-gray-500">
                        Satu kali klik sudah cukup. File ZIP disiapkan sambil diunduh, jadi prosesnya bisa memakan
                        waktu beberapa saat tergantung jumlah foto.
                    </p>
                @endif

                <p x-show="downloadedCount > 0" class="mb-3 text-xs text-gray-500">
                    Sudah diunduh: <span x-text="downloadedCount"></span> dari {{ $deliverables->count() }} foto
                </p>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($deliverables as $item)
                        <div class="overflow-hidden rounded-lg bg-white shadow"
                             :class="isDownloaded({{ $item->id }}) ? 'ring-2 ring-green-500' : ''">
                            <div class="relative aspect-square bg-gradient-to-br from-gray-200 to-gray-300">
                                <span class="absolute inset-0 flex items-center justify-center px-1 text-center text-xs text-gray-500">
                                    {{ $item->file_name }}
                                </span>
                                <img src="{{ route('delivery.thumb', [$project->share_token, $item]) }}"
                                     alt="{{ $item->file_name }}"
                                     loading="lazy"
                                     onerror="this.remove()"
                                     class="absolute inset-0 h-full w-full object-cover">

                                <span x-show="isDownloaded({{ $item->id }})"
                                      class="absolute right-2 top-2 rounded-full bg-green-600 px-2 py-0.5 text-xs font-semibold text-white">
                                    ✓ Diunduh
                                </span>
                            </div>
                            <a href="{{ route('delivery.download', [$project->share_token, $item]) }}"
                               @click="clickDownload($event, {{ $item->id }})"
                               class="block px-3 py-2 text-center text-sm font-semibold"
                               :class="downloading[{{ $item->id }}]
                                   ? 'text-gray-400'
                                   : (isDownloaded({{ $item->id }}) ? 'text-green-700' : 'text-blue-600')">
                                <span x-text="downloading[{{ $item->id }}]
                                    ? 'Mengunduh...'
                                    : (isDownloaded({{ $item->id }}) ? 'Unduh lagi' : 'Unduh')"></span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif ($project->status === \App\Enums\ProjectStatus::Editing)
            <div class="mb-3 rounded bg-blue-100 p-3 text-sm text-blue-800">
                Pilihan terkirim. Fotografer sedang mengedit foto pilihanmu, cek lagi nanti di link ini.
            </div>
        @else
            <div x-show="locked" class="mb-3 rounded bg-green-100 p-3 text-sm text-green-800">
                Pilihan terkirim, menunggu hasil edit dari fotografer. Pilihan tidak bisa diubah lagi.
                Kalau perlu mengganti, hubungi fotografer kamu.
            </div>
        @endif

        <div x-show="error" x-transition class="mb-3 rounded bg-red-100 p-3 text-sm text-red-800" x-text="error"></div>

        @if ($photos->isEmpty())
            <p class="py-16 text-center text-gray-500">Foto belum tersedia. Hubungi fotografer kamu.</p>
        @else
            <p x-show="!locked" class="mb-2 text-xs text-gray-500">
                Ketuk foto untuk melihatnya lebih besar. Ketuk lingkaran di pojok untuk memilih.
            </p>

            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($photos as $photo)
                    <div class="relative aspect-square overflow-hidden rounded-lg bg-gradient-to-br from-gray-200 to-gray-300 transition"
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

                        {{-- Ketuk foto: buka tampilan besar --}}
                        <button type="button"
                                @click="open({{ $loop->index }})"
                                class="absolute inset-0"
                                aria-label="Lihat foto {{ $photo->file_name }}"></button>

                        {{-- Lingkaran pilih --}}
                        <button type="button"
                                x-show="!locked || isSelected({{ $photo->id }})"
                                @click.stop="toggle({{ $photo->id }})"
                                :disabled="locked"
                                class="absolute right-2 top-2 z-10 flex h-8 w-8 items-center justify-center rounded-full border-2 text-sm"
                                :class="isSelected({{ $photo->id }})
                                    ? 'border-blue-600 bg-blue-600 text-white'
                                    : 'border-white bg-black/30 text-transparent'"
                                :aria-label="isSelected({{ $photo->id }}) ? 'Batalkan pilihan' : 'Pilih foto'">
                            ✓
                        </button>

                        {{-- Penanda ada catatan --}}
                        <span x-show="notes[{{ $photo->id }}]"
                              class="absolute bottom-2 left-2 rounded bg-black/60 px-1.5 py-0.5 text-xs text-white">
                            📝
                        </span>
                    </div>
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

    {{-- Tampilan besar --}}
    <template x-if="viewing && current">
        <div class="fixed inset-0 z-30 flex flex-col bg-black text-white" role="dialog" aria-modal="true">
            <div class="flex items-center justify-between gap-3 px-3 py-2">
                <button type="button" @click="close()" class="rounded px-2 py-1 text-xl" aria-label="Tutup">✕</button>
                <p class="min-w-0 truncate text-sm text-gray-300" x-text="current.name"></p>
                <p class="shrink-0 text-sm text-gray-300">
                    <span x-text="index + 1"></span> / <span x-text="photos.length"></span>
                </p>
            </div>

            <div class="relative min-h-0 flex-1"
                 @touchstart.passive="touchX = $event.changedTouches[0].clientX"
                 @touchend.passive="swipe($event)">

                <div class="absolute inset-0 flex items-center justify-center px-6 text-center text-sm text-gray-400">
                    <span x-show="current.img && !imgLoaded && !imgError">Memuat foto...</span>
                    <span x-show="!current.img || imgError"
                          x-text="current.name + ' (pratinjau tidak tersedia)'"></span>
                </div>

                <template x-if="current.img">
                    <img :src="largeUrl(current)"
                         :alt="current.name"
                         x-on:load="imgLoaded = true"
                         x-on:error="imgError = true"
                         class="relative h-full w-full object-contain transition-opacity duration-200"
                         :class="imgLoaded ? 'opacity-100' : 'opacity-0'">
                </template>

                <button type="button" x-show="photos.length > 1" @click="prev()"
                        class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 px-3 py-2 text-2xl"
                        aria-label="Foto sebelumnya">‹</button>
                <button type="button" x-show="photos.length > 1" @click="next()"
                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-black/50 px-3 py-2 text-2xl"
                        aria-label="Foto berikutnya">›</button>
            </div>

            <div class="bg-neutral-900 p-3">
                <div class="mx-auto max-w-xl">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm text-gray-300">
                            <span class="font-semibold" x-text="count"></span> / {{ $project->edit_quota }} dipilih
                        </p>

                        <button type="button"
                                x-show="!locked"
                                @click="toggle(current.id)"
                                :disabled="busy !== null || !canPick(current.id)"
                                class="rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-50"
                                :class="isSelected(current.id) ? 'bg-blue-600 text-white' : 'bg-white text-gray-900'">
                            <span x-text="isSelected(current.id)
                                ? '✓ Dipilih'
                                : (canPick(current.id) ? 'Pilih foto ini' : 'Kuota penuh')"></span>
                        </button>
                    </div>

                    <p x-show="error" x-text="error" class="mt-2 text-sm text-red-300"></p>

                    <div class="mt-3" x-show="!locked || notes[current.id]">
                        <textarea x-model="noteDraft"
                                  @input="queueNote()"
                                  maxlength="300"
                                  rows="2"
                                  :disabled="locked || !isSelected(current.id)"
                                  :placeholder="isSelected(current.id)
                                      ? 'Catatan untuk foto ini, misalnya: tolong cerahkan sedikit'
                                      : 'Pilih foto ini dulu untuk menulis catatan'"
                                  class="w-full rounded-lg border-0 bg-neutral-800 p-2 text-sm text-white placeholder-gray-500 disabled:opacity-50"></textarea>

                        <p class="mt-1 text-xs text-gray-400" x-show="!locked">
                            <span x-text="noteDraft.length"></span>/300
                            <span x-show="noteStatus === 'saving'"> · menyimpan...</span>
                            <span x-show="noteStatus === 'saved'"> · tersimpan</span>
                            <span x-show="noteStatus === 'error'" class="text-red-300"> · gagal menyimpan</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </template>

    {{-- Dialog konfirmasi --}}
    <div x-show="confirming" x-transition.opacity
         class="fixed inset-0 z-40 flex items-end justify-center bg-black/50 p-4 sm:items-center"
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