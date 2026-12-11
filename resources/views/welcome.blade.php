<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>foto-pilih: pilih foto hasil jepretan lewat satu link</title>
    <meta name="description" content="Klien memilih foto lewat satu link, fotografer menerima daftar pilihan yang rapi dan mengirim hasil edit di tempat yang sama.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">

    <header class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
        <span class="text-lg font-bold">foto-pilih</span>

        <nav class="flex items-center gap-2 text-sm">
            @auth
                <a href="{{ route('dashboard') }}" class="rounded bg-gray-800 px-4 py-2 text-white">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="px-3 py-2 text-gray-700">Masuk</a>

                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded bg-gray-800 px-4 py-2 text-white">Daftar</a>
                @endif
            @endauth
        </nav>
    </header>

    <main class="mx-auto max-w-5xl px-4">

        {{-- Pembuka --}}
        <section class="py-12 text-center sm:py-20">
            <h1 class="mx-auto max-w-2xl text-3xl font-bold leading-tight sm:text-5xl">
                Pilih foto hasil jepretan, cukup lewat satu link
            </h1>
            <p class="mx-auto mt-4 max-w-xl text-gray-600">
                Tidak perlu lagi bolak-balik antara Google Drive dan WhatsApp untuk mencatat nomor foto.
                Klien memilih langsung di galeri, fotografer menerima daftarnya dengan rapi.
            </p>

            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white">Buka dashboard</a>
                @else
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="rounded-lg bg-blue-600 px-6 py-3 font-semibold text-white">Daftar sebagai fotografer</a>
                    @endif
                    <a href="{{ route('login') }}"
                       class="rounded-lg border bg-white px-6 py-3 font-semibold text-gray-800">Masuk</a>
                @endauth
            </div>

            <p class="mt-4 text-sm text-gray-500">
                Kamu klien? Buka saja link galeri yang dikirim fotografermu, tanpa perlu daftar.
            </p>
        </section>

        {{-- Cara kerja --}}
        <section class="pb-12">
            <h2 class="mb-6 text-center text-xl font-semibold">Cara kerjanya</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-xl bg-white p-6 shadow">
                    <p class="mb-2 text-sm font-semibold text-blue-600">1. Fotografer menyiapkan</p>
                    <p class="text-sm text-gray-600">
                        Buat proyek, pilih paket, dan tempel link folder Google Drive berisi foto.
                        Foto tetap tersimpan di Drive-mu. Kirim satu link galeri ke klien lewat WhatsApp.
                    </p>
                </div>

                <div class="rounded-xl bg-white p-6 shadow">
                    <p class="mb-2 text-sm font-semibold text-blue-600">2. Klien memilih</p>
                    <p class="text-sm text-gray-600">
                        Lihat foto dengan ukuran besar, ketuk untuk memilih, dan tulis catatan per foto.
                        Kuota paket dihitung otomatis, jadi tidak ada yang kelebihan atau lupa dihitung.
                    </p>
                </div>

                <div class="rounded-xl bg-white p-6 shadow">
                    <p class="mb-2 text-sm font-semibold text-blue-600">3. Hasil edit dikirim balik</p>
                    <p class="text-sm text-gray-600">
                        Fotografer menempel folder hasil edit, lalu klien mengunduhnya dari link yang sama,
                        satu per satu atau sekaligus dalam satu file ZIP.
                    </p>
                </div>
            </div>
        </section>

        {{-- Untuk siapa --}}
        <section class="grid gap-4 pb-16 md:grid-cols-2">
            <div class="rounded-xl bg-white p-6 shadow">
                <h3 class="mb-3 font-semibold">Untuk fotografer</h3>
                <ul class="list-disc space-y-1 pl-5 text-sm text-gray-600">
                    <li>Daftar pilihan klien rapi, bisa disalin atau diunduh sebagai CSV untuk dicari di Lightroom.</li>
                    <li>Status tiap proyek jelas, dari menunggu pilihan sampai selesai.</li>
                    <li>Notifikasi email saat klien selesai memilih.</li>
                    <li>Pilihan terkunci setelah dikirim, dan bisa dibuka lagi kalau klien minta ganti.</li>
                </ul>
            </div>

            <div class="rounded-xl bg-white p-6 shadow">
                <h3 class="mb-3 font-semibold">Untuk klien</h3>
                <ul class="list-disc space-y-1 pl-5 text-sm text-gray-600">
                    <li>Tanpa akun dan tanpa login, cukup buka link dari HP.</li>
                    <li>Pilihan tersimpan otomatis, boleh ditutup dan dilanjutkan nanti.</li>
                    <li>Sisa kuota terlihat jelas, jadi tidak perlu menghitung sendiri.</li>
                    <li>Hasil edit diunduh di halaman yang sama dengan tempat memilih.</li>
                </ul>
            </div>
        </section>
    </main>

    <footer class="border-t bg-white">
        <div class="mx-auto max-w-5xl px-4 py-6 text-center text-xs text-gray-500">
            foto-pilih · alat bantu seleksi foto untuk fotografer
        </div>
    </footer>

</body>
</html>