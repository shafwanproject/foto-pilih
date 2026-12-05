<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleDriveController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->scopes(['https://www.googleapis.com/auth/drive.readonly'])
            ->with([
                'access_type' => 'offline', // minta refresh token
                'prompt' => 'consent',      // pastikan refresh token selalu diberikan
            ])
            ->redirect();
    }

    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('dashboard')
                ->with('error', 'Izin Google Drive tidak diberikan.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('dashboard')
                ->with('error', 'Gagal menghubungkan Google Drive. Pastikan kamu membuka aplikasi lewat 127.0.0.1:8000, lalu coba lagi.');
        }

        $data = [
            'google_email' => $google->getEmail(),
            'google_access_token' => $google->token,
            'google_token_expires_at' => now()->addSeconds((int) $google->expiresIn),
        ];

        // Refresh token hanya dikirim Google saat persetujuan
        if ($google->refreshToken) {
            $data['google_refresh_token'] = $google->refreshToken;
        }

        $request->user()->forceFill($data)->save();

        return redirect()->route('dashboard')->with('status', 'Google Drive berhasil terhubung.');
    }

    public function disconnect(Request $request)
    {
        $request->user()->forceFill([
            'google_email' => null,
            'google_access_token' => null,
            'google_refresh_token' => null,
            'google_token_expires_at' => null,
        ])->save();

        return redirect()->route('dashboard')->with('status', 'Koneksi Google Drive diputus.');
    }
}