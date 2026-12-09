<!DOCTYPE html>
<html lang="id">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.5;">
    <p>Halo,</p>

    <p>
        <strong>{{ $project->client->name }}</strong> sudah mengirim pilihan foto untuk proyek
        <strong>{{ $project->title }}</strong>.
    </p>

    <p>
        Jumlah foto dipilih:
        <strong>{{ $project->selections()->count() }}</strong> dari {{ $project->edit_quota }}
    </p>

    <p>
        <a href="{{ route('projects.show', $project) }}"
           style="display: inline-block; padding: 10px 18px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px;">
            Lihat daftar pilihan
        </a>
    </p>

    <p style="color: #6b7280; font-size: 13px;">
        Dari halaman proyek, kamu bisa menyalin nama file atau mengunduh CSV untuk dicari di Lightroom.
    </p>
</body>
</html>