<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Photo;
use App\Models\Project;
use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GalleryController extends Controller
{
    public function show(string $token)
    {
        $project = $this->findProject($token);
        $project->load('client', 'package');

        $photos = $project->photos()->orderBy('file_name')->get();
        $selectedIds = $project->selections()->pluck('photo_id')->all();

        return view('gallery.show', compact('project', 'photos', 'selectedIds'));
    }

    public function thumb(string $token, Photo $photo, GoogleDriveService $drive)
    {
        $project = $this->findProject($token);

        abort_if($photo->project_id !== $project->id, 404);
        abort_if(! $photo->drive_file_id, 404);

        $path = 'thumbs/'.$photo->id.'.jpg';
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            try {
                $bytes = $drive->thumbnail($project->user, $photo->drive_file_id);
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

        return match ($result) {
            'locked' => response()->json(['message' => 'Pilihan sudah pernah dikirim.'], 423),
            'empty' => response()->json(['message' => 'Pilih minimal satu foto dulu.'], 422),
            default => response()->json(['message' => 'Pilihan terkirim.']),
        };
    }

    private function findProject(string $token): Project
    {
        return Project::where('share_token', $token)->firstOrFail();
    }
}