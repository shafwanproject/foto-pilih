<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $project->title }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $studioName = $project->user->studio_name ?: $project->user->name;

        $accent = $project->user->brand_color;
        if (! $accent || ! preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#a8643f';
        }

        // Pilih warna teks yang terbaca di atas warna aksen
        $hex = ltrim($accent, '#');
        $lum = (0.299 * hexdec(substr($hex, 0, 2))
              + 0.587 * hexdec(substr($hex, 2, 2))
              + 0.114 * hexdec(substr($hex, 4, 2))) / 255;
        $ink = $lum > 0.65 ? '#2b2118' : '#ffffff';

        $deliverables = $project->status === \App\Enums\ProjectStatus::Done
            ? $project->deliverables()->orderBy('file_name')->get()
            : collect();
    @endphp

    <style>
        :root {
            --accent: {{ $accent }};
            --accent-ink: {{ $ink }};
            --paper: #faf6ef;
            --card: #fffdf8;
            --line: #e8dfd0;
            --text: #3b3128;
            --muted: #8a7b6a;
        }
        body.page { background: var(--paper); color: var(--text); }
        .serif { font-family: 'Cormorant Garamond', Georgia, 'Times New Roman', serif; }
        .muted { color: var(--muted); }
        .glass { background: rgba(250, 246, 239, 0.94); backdrop-filter: blur(8px); border-color: var(--line); }
        .card { background: var(--card); border: 1px solid var(--line); }
        .ph { background: linear-gradient(135deg, #efe6d6, #e2d6c0); }
        .btn-accent { background: var(--accent); color: var(--accent-ink); }
        .bar-accent { background: var(--accent); }
        .ring-accent { box-shadow: 0 0 0 3px var(--accent); }
        .dot-on { background: var(--accent); border-color: var(--accent); color: var(--accent-ink); }
        .dot-off { background: rgba(0, 0, 0, 0.28); border-color: #ffffff; color: transparent; }
    </style>
</head>
<body class="page antialiased">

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
    <header class="glass sticky top-0 z-10 border-b">
        <div class="mx-auto max-w-6xl px-4 py-3">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="muted truncate text-xs font-medium uppercase tracking-widest">{{ $studioName }}</p>
                    <h1 class="serif truncate text-2xl font-semibold leading-tight">{{ $project->title }}</h1>
                </div>
                <div class="shrink-0 text-right">
                    <span class="serif text-3xl font-semibold" x-text="count"></span>
                    <span class="muted text-sm">/ {{ $project->edit_quota }}</span>
                </div>
            </div>

            <div class="mt-2 h-1 w-full overflow-hidden rounded-full" style="background: var(--line)">
                <div class="bar-accent h-full rounded-full transition-all duration-300"
                     :style="`width: ${percent}%`"></div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-3 pb-28 pt-5 sm:px-4">

        {{-- Sapaan --}}
        <div class="mb-6 text-center">
            <p class="serif text-2xl">Halo, {{ $project->client->name }}</p>
            <p class="muted mx-auto mt-1 max-w-md text-sm">
                @if ($project->status === \App\Enums\ProjectStatus::Done)
                    Terima kasih sudah mempercayakan momenmu kepada kami. Hasil edit sudah siap diunduh.
                @else
                    Pilih hingga {{ $project->edit_quota }} foto favoritmu
                    @if ($project->package) dari paket {{ $project->package->name }} @endif.
                    Ketuk foto untuk melihatnya lebih besar.
                @endif
            </p>
        </div>

        @if ($project->status === \App\Enums\ProjectStatus::Done)
            <section class="mb-10">
                @if ($deliverables->count() > 1)
                    <a href="{{ route('delivery.download-all', $project->share_token) }}"
                       @click="clickZip($event)"
                       :aria-disabled="zipBusy"
                       class="mx-auto mb-2 block max-w-md rounded-xl px-4 py-3 text-center text-sm font-semibold"
                       :class="zipBusy ? 'cursor-not-allowed bg-stone-400 text-white' : 'btn-accent'">
                        <span x-text="zipBusy
                            ? 'Unduhan dimulai, cek folder Unduhan'
                            : (zipStarted ? 'Unduh lagi (ZIP)' : 'Unduh semua (ZIP)')"></span>
                    </a>
                    <p class="muted mx-auto mb-4 max-w-md text-center text-xs">
                        Satu kali klik sudah cukup. File ZIP disiapkan sambil diunduh, jadi prosesnya bisa memakan
                        waktu beberapa saat tergantung jumlah foto.
                    </p>
                @endif

                <p x-show="downloadedCount > 0" class="muted mb-3 text-center text-xs">
                    Sudah diunduh: <span x-text="downloadedCount"></span> dari {{ $deliverables->count() }} foto
                </p>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($deliverables as $item)
                        <div class="card overflow-hidden rounded-xl"
                             :class="isDownloaded({{ $item->id }}) ? 'ring-accent' : ''">
                            <div class="ph relative aspect-square">
                                <span class="muted absolute inset-0 flex items-center justify-center px-1 text-center text-xs">
                                    {{ $item->file_name }}
                                </span>
                                <img src="{{ route('delivery.thumb', [$project->share_token, $item]) }}"
                                     alt="{{ $item->file_name }}"
                                     loading="lazy"
                                     onerror="this.remove()"
                                     class="absolute inset-0 h-full w-full object-cover">

                                <span x-show="isDownloaded({{ $item->id }})"
                                      class="btn-accent absolute right-2 top-2 rounded-full px-2 py-0.5 text-xs font-semibold">
                                    ✓ Diunduh
                                </span>
                            </div>
                            <a href="{{ route('delivery.download', [$project->share_token, $item]) }}"
                               @click="clickDownload($event, {{ $item->id }})"
                               class="block px-3 py-2 text-center text-sm font-semibold"
                               :class="downloading[{{ $item->id }}] ? 'text-stone-400' : ''"
                               :style="downloading[{{ $item->id }}] ? '' : 'color: var(--accent)'">
                                <span x-text="downloading[{{ $item->id }}]
                                    ? 'Mengunduh...'
                                    : (isDownloaded({{ $item->id }}) ? 'Unduh lagi' : 'Unduh')"></span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @elseif ($project->status === \App\Enums\ProjectStatus::Editing)
            <div class="mx-auto mb-5 max-w-xl rounded-xl border border-amber-200 bg-amber-50 p-3 text-center text-sm text-amber-900">
                Pilihan terkirim. Fotografer sedang mengedit foto pilihanmu, cek lagi nanti di link ini.
            </div>
        @else
            <div x-show="locked" class="mx-auto mb-5 max-w-xl rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-center text-sm text-emerald-900">
                Pilihan terkirim, menunggu hasil edit dari fotografer. Pilihan tidak bisa diubah lagi.
                Kalau perlu mengganti, hubungi fotografer kamu.
            </div>
        @endif

        <div x-show="error" x-transition
             class="mx-auto mb-4 max-w-xl rounded-xl border border-red-200 bg-red-50 p-3 text-center text-sm text-red-800"
             x-text="error"></div>

        @if ($photos->isEmpty())
            <p class="muted py-16 text-center">Foto belum tersedia. Hubungi fotografer kamu.</p>
        @else
            @if ($project->status === \App\Enums\ProjectStatus::Done)
                <p class="serif muted mb-3 text-center text-xl">Foto yang kamu pilih</p>
            @endif

            {{-- Tata letak bertingkat dengan rasio asli --}}
            <div class="columns-2 gap-3 sm:columns-3 lg:columns-4">
                @foreach ($photos as $photo)
                    @php
                        $ratio = ($photo->width && $photo->height)
                            ? round(max(0.5, min(2.5, $photo->width / $photo->height)), 4)
                            : 1.5;
                    @endphp

                    <div class="mb-3 break-inside-avoid">
                        <div class="ph relative overflow-hidden rounded-lg transition"
                             style="aspect-ratio: {{ $ratio }}"
                             :class="{
                                 'ring-accent': isSelected({{ $photo->id }}),
                                 'opacity-40': !canPick({{ $photo->id }}) && !locked,
                                 'animate-pulse': busy === {{ $photo->id }},
                             }">
                            <span class="muted absolute inset-0 flex items-center justify-center px-1 text-center text-xs">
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
                                    :class="isSelected({{ $photo->id }}) ? 'dot-on' : 'dot-off'"
                                    :aria-label="isSelected({{ $photo->id }}) ? 'Batalkan pilihan' : 'Pilih foto'">
                                ✓
                            </button>

                            {{-- Penanda ada catatan --}}
                            <span x-show="notes[{{ $photo->id }}]"
                                  class="absolute bottom-2 left-2 rounded bg-black/60 px-1.5 py-0.5 text-xs text-white">
                                📝
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <p class="muted mt-8 text-center text-xs">
            Link galeri ini bersifat pribadi, mohon tidak dibagikan ke orang lain.
        </p>
    </main>

    {{-- Bar bawah: tombol kirim --}}
    <div x-show="!locked" class="glass fixed inset-x-0 bottom-0 z-10 border-t p-3">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3">
            <p class="text-sm">
                <span class="font-semibold" x-text="count"></span>
                <span class="muted">dari {{ $project->edit_quota }} foto dipilih</span>
            </p>
            <button type="button"
                    @click="confirming = true"
                    :disabled="count === 0"
                    class="btn-accent rounded-lg px-5 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-40">
                Kirim Pilihan
            </button>
        </div>
    </div>

    {{-- Tampilan besar --}}
    <template x-if="viewing && current">
        <div class="fixed inset-0 z-30 flex flex-col text-white" style="background: #1c1713" role="dialog" aria-modal="true">
            <div class="flex items-center justify-between gap-3 px-3 py-2">
                <button type="button" @click="close()" class="rounded px-2 py-1 text-xl" aria-label="Tutup">✕</button>
                <p class="min-w-0 truncate text-sm text-stone-300" x-text="current.name"></p>
                <p class="shrink-0 text-sm text-stone-300">
                    <span x-text="index + 1"></span> / <span x-text="photos.length"></span>
                </p>
            </div>

            <div class="relative min-h-0 flex-1"
                 @touchstart.passive="touchX = $event.changedTouches[0].clientX"
                 @touchend.passive="swipe($event)">

                <div class="absolute inset-0 flex items-center justify-center px-6 text-center text-sm text-stone-400">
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

            <div class="p-3" style="background: #2a231d">
                <div class="mx-auto max-w-xl">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm text-stone-300">
                            <span class="font-semibold" x-text="count"></span> / {{ $project->edit_quota }} dipilih
                        </p>

                        <button type="button"
                                x-show="!locked"
                                @click="toggle(current.id)"
                                :disabled="busy !== null || !canPick(current.id)"
                                class="rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-50"
                                :class="isSelected(current.id) ? 'btn-accent' : 'bg-white text-stone-900'">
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
                                  class="w-full rounded-lg border-0 p-2 text-sm text-white placeholder-stone-500 disabled:opacity-50"
                                  style="background: #3a3129"></textarea>

                        <p class="mt-1 text-xs text-stone-400" x-show="!locked">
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
        <div class="card w-full max-w-sm rounded-2xl p-5" @click.outside="confirming = false">
            <h2 class="serif text-2xl font-semibold">Kirim pilihan?</h2>
            <p class="muted mt-2 text-sm">
                Kamu memilih <strong class="text-stone-800" x-text="count"></strong> dari {{ $project->edit_quota }} foto.
                Setelah dikirim, pilihan <strong class="text-stone-800">tidak bisa diubah</strong>.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="confirming = false"
                        class="rounded-lg border bg-white px-4 py-2 text-sm" style="border-color: var(--line)">Periksa lagi</button>
                <button type="button" @click="submit()" :disabled="submitting"
                        class="btn-accent rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-60">
                    <span x-show="!submitting">Ya, kirim</span>
                    <span x-show="submitting">Mengirim...</span>
                </button>
            </div>
        </div>
    </div>
</div>

</body>
</html>