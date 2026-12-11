<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

class GoogleDriveService
{
    private const API = 'https://www.googleapis.com/drive/v3';

    /**
     * Ambil ID folder dari link Drive atau ID polos.
     */
    public function folderIdFromInput(string $input): ?string
    {
        $input = trim($input);

        if (preg_match('#/folders/([a-zA-Z0-9_-]+)#', $input, $m)) {
            return $m[1];
        }

        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $input, $m)) {
            return $m[1];
        }

        return preg_match('/^[a-zA-Z0-9_-]{10,}$/', $input) ? $input : null;
    }

    /**
     * Pastikan ID itu folder yang bisa diakses akun Drive yang terhubung.
     */
    public function folderName(User $user, string $folderId): string
    {
        $res = Http::withToken($this->accessToken($user))
            ->get(self::API.'/files/'.$folderId, [
                'fields' => 'id,name,mimeType',
                'supportsAllDrives' => 'true',
            ]);

        if ($res->status() === 404) {
            throw new RuntimeException('Folder tidak ditemukan, atau tidak bisa diakses oleh akun Drive yang terhubung.');
        }

        if ($res->failed()) {
            throw new RuntimeException('Gagal membaca folder Drive ('.$res->status().'): '.$res->json('error.message', 'tanpa pesan'));
        }

        if ($res->json('mimeType') !== 'application/vnd.google-apps.folder') {
            throw new RuntimeException('Link itu bukan folder. Tempel link folder Drive.');
        }

        return $res->json('name');
    }

    /**
     * Daftar semua gambar di dalam satu folder.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function listImages(User $user, string $folderId): array
    {
        $token = $this->accessToken($user);
        $files = [];
        $pageToken = null;

        do {
            $res = Http::withToken($token)->get(self::API.'/files', array_filter([
                'q' => "'{$folderId}' in parents and mimeType contains 'image/' and trashed = false",
                'fields' => 'nextPageToken, files(id, name, imageMediaMetadata(width, height, rotation))',
                'pageSize' => 1000,
                'orderBy' => 'name',
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
                'pageToken' => $pageToken,
            ]));

            if ($res->failed()) {
                throw new RuntimeException('Gagal membaca isi folder Drive ('.$res->status().'): '.$res->json('error.message', 'tanpa pesan'));
            }

            foreach ($res->json('files', []) as $file) {
                $meta = $file['imageMediaMetadata'] ?? [];
                $width = $meta['width'] ?? null;
                $height = $meta['height'] ?? null;

                // Rotasi ganjil (90 atau 270 derajat) menukar lebar dan tinggi
                if ($width && $height && (($meta['rotation'] ?? 0) % 2) === 1) {
                    [$width, $height] = [$height, $width];
                }

                $files[] = [
                    'id' => $file['id'],
                    'name' => $file['name'],
                    'width' => $width,
                    'height' => $height,
                ];
            }

            $pageToken = $res->json('nextPageToken');
        } while ($pageToken);

        return $files;
    }

    /**
     * Ambil gambar thumbnail (isi file) dari Drive. Null kalau tidak tersedia.
     */
    public function thumbnail(User $user, string $fileId, int $size = 480): ?string
    {
        $token = $this->accessToken($user);

        $meta = Http::withToken($token)->get(self::API.'/files/'.$fileId, [
            'fields' => 'thumbnailLink',
            'supportsAllDrives' => 'true',
        ]);

        $link = $meta->json('thumbnailLink');

        if (! $link) {
            return null;
        }

        // Link bawaan berukuran kecil (=s220). Minta ukuran lebih besar.
        $link = preg_replace('/=s\d+$/', '=s'.$size, $link);

        $img = Http::withToken($token)->get($link);

        return $img->successful() ? $img->body() : null;
    }

    /**
     * Buka file asli dari Drive sebagai stream, supaya bisa diteruskan ke klien
     * tanpa memuat seluruh file ke memori.
     */
    public function download(User $user, string $fileId): ResponseInterface
    {
        $res = Http::withToken($this->accessToken($user))
            ->withOptions(['stream' => true])
            ->get(self::API.'/files/'.$fileId, [
                'alt' => 'media',
                'supportsAllDrives' => 'true',
            ]);

        if ($res->failed()) {
            throw new RuntimeException('Gagal mengunduh file dari Drive ('.$res->status().').');
        }

        return $res->toPsrResponse();
    }

    /**
     * Access token yang masih berlaku. Diperbarui otomatis pakai refresh token.
     */
    private function accessToken(User $user): string
    {
        if (! $user->hasDriveConnected()) {
            throw new RuntimeException('Google Drive belum terhubung.');
        }

        if ($user->google_access_token
            && $user->google_token_expires_at
            && $user->google_token_expires_at->gt(now()->addMinute())) {
            return $user->google_access_token;
        }

        $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'refresh_token' => $user->google_refresh_token,
            'grant_type' => 'refresh_token',
        ]);

        if ($res->failed()) {
            // Refresh token kedaluwarsa atau dicabut (di mode Testing sekitar 7 hari)
            if ($res->json('error') === 'invalid_grant') {
                $user->forceFill([
                    'google_access_token' => null,
                    'google_refresh_token' => null,
                    'google_token_expires_at' => null,
                ])->save();

                throw new RuntimeException('Koneksi Google Drive kedaluwarsa. Hubungkan ulang dari Dashboard.');
            }

            throw new RuntimeException('Gagal memperbarui akses Google Drive. Coba lagi.');
        }

        $user->forceFill([
            'google_access_token' => $res->json('access_token'),
            'google_token_expires_at' => now()->addSeconds((int) $res->json('expires_in')),
        ])->save();

        return $user->google_access_token;
    }
}