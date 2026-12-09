<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terlalu banyak permintaan</title>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background: #f9fafb; color: #111827;
               display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 16px; }
        .card { max-width: 420px; background: #fff; border-radius: 12px; padding: 24px;
                box-shadow: 0 1px 3px rgba(0,0,0,.12); text-align: center; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        p { font-size: 14px; color: #4b5563; line-height: 1.5; margin: 0 0 16px; }
        a { display: inline-block; padding: 10px 18px; background: #2563eb; color: #fff;
            text-decoration: none; border-radius: 8px; font-size: 14px; font-weight: 600; }
    </style>
</head>
<body>
    @php $wait = $exception->getHeaders()['Retry-After'] ?? null; @endphp

    <div class="card">
        <h1>Tunggu sebentar ya</h1>
        <p>
            Kamu menekan tombol terlalu sering dalam waktu singkat.
            @if ($wait)
                Coba lagi sekitar {{ $wait }} detik lagi.
            @else
                Coba lagi sebentar lagi.
            @endif
            Kalau unduhan sebelumnya masih berjalan, cukup tunggu sampai selesai.
        </p>
        <a href="javascript:history.back()">Kembali</a>
    </div>
</body>
</html>