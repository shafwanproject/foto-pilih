<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Mail\SelectionSubmitted;
use App\Models\Photo;
use App\Models\Project;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GalleryController extends Controller
{
    public function show(string $token)
    {
        $project = $this->findProject($token);
         $project->load('client', 'package', 'user');

        $photos = $project->photos()->orderBy('file_name')->get();
        $selectedIds = $project->selections()->pluck('photo_id')->all();
        $notes = $project->selections()->whereNotNull('note')->pluck('note', 'photo_id')->all();

        return view('gallery.show', compact('project', 'photos', 'selectedIds', 'notes'));
    }

    public function thumb(string $token, Photo $photo, GoogleDriveService $drive)
    {
        return $this->preview($token, $photo, $drive, '', 480);
    }

    public function large(string $token, Photo $photo, GoogleDriveService $drive)
    {
        return $this->preview($token, $photo, $drive, 'l', 1600);
    }

    public function toggle(string $token, Photo $photo)
    {
        $project = $this->findProject($token);

        // Foto harus milik proyek ini
        abort_if($photo->project_id !== $project->id, 404);

        if ($project->isLocked()) {
            return response()->json(['message' => 'Pilihan sudah dikirim dan terkunci.'], 423);
        }

        $ok = DB::transaction(function () use ($project, $photo) {
            // Kunci baris proyek supaya dua ketukan bersamaan tidak melewati kuota
            Project::whereKey($project->id)->lockForUpdate()->first();

            $existing = $project->selections()->where('photo_id', $photo->id)->first();

            if ($existing) {
                $existing->delete();

                return true;
            }

            if ($project->selections()->count() >= $project->edit_quota) {
                return false;
            }

            $project->selections()->create(['photo_id' => $photo->id]);

            return true;
        });

        if (! $ok) {
            return response()->json(['message' => 'Kuota sudah penuh. Batalkan satu foto dulu.'], 422);
        }

        return response()->json([
            'selected_ids' => $project->selections()->pluck('photo_id')->all(),
        ]);
    }

    public function note(Request $request, string $token, Photo $photo)
    {
        $project = $this->findProject($token);

        abort_if($photo->project_id !== $project->id, 404);

        if ($project->isLocked()) {
            return response()->json(['message' => 'Pilihan sudah dikirim, catatan tidak bisa diubah.'], 423);
        }

        $data = $request->validate(
            ['note' => ['nullable', 'string', 'max:300']],
            ['note.max' => 'Catatan maksimal 300 karakter.'],
        );

        $selection = $project->selections()->where('photo_id', $photo->id)->first();

        if (! $selection) {
            return response()->json(['message' => 'Pilih foto ini dulu sebelum menulis catatan.'], 422);
        }

        $selection->update(['note' => $data['note'] ?? null]);

        return response()->json(['note' => $selection->note]);
    }

    public function submit(string $token)
    {
        $project = $this->findProject($token);

        $result = DB::transaction(function () use ($project) {
            $fresh = Project::whereKey($project->id)->lockForUpdate()->first();

            if ($fresh->isLocked()) {
                return 'locked';
            }

            if ($fresh->selections()->count() === 0) {
                return 'empty';
            }

            $fresh->update([
                'status' => ProjectStatus::Submitted,
                'submitted_at' => now(),
            ]);

            return 'ok';
        });

        if ($result === 'ok') {
            $this->notifyPhotographer($project);
        }

        return match ($result) {
            'locked' => response()->json(['message' => 'Pilihan sudah pernah dikirim.'], 423),
            'empty' => response()->json(['message' => 'Pilih minimal satu foto dulu.'], 422),
            default => response()->json(['message' => 'Pilihan terkirim.']),
        };
    }

    /**
     * Gambar pratinjau dari Drive, disimpan di storage supaya Drive hanya dipanggil sekali per foto.
     * Prefix membedakan ukuran: '' untuk thumbnail, 'l' untuk foto besar.
     */
    private function preview(string $token, Photo $photo, GoogleDriveService $drive, string $prefix, int $size)
    {
        $project = $this->findProject($token);

        abort_if($photo->project_id !== $project->id, 404);
        abort_if(! $photo->drive_file_id, 404);

        $path = 'thumbs/'.$prefix.$photo->id.'.jpg';
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            try {
                $bytes = $drive->thumbnail($project->user, $photo->drive_file_id, $size);
            } catch (RuntimeException $e) {
                abort(404);
            }

            abort_if($bytes === null, 404);

            $disk->put($path, $bytes);
        }

        return response($disk->get($path), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Kegagalan kirim email tidak boleh menggagalkan pengiriman pilihan klien.
     */
    private function notifyPhotographer(Project $project): void
    {
        try {
            $project->load('user', 'client');

            Mail::to($project->user->email)->send(new SelectionSubmitted($project));
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function findProject(string $token): Project
    {
        return Project::where('share_token', $token)->firstOrFail();
    }
}