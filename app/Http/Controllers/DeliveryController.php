<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Deliverable;
use App\Models\Project;
use App\Services\GoogleDriveService;
use GuzzleHttp\Psr7\StreamWrapper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

class DeliveryController extends Controller
{
    // ---------- Fotografer ----------

    public function importResults(Request $request, Project $project, GoogleDriveService $drive)
    {
        $this->authorizeOwner($project);

        $request->validate(['result_folder' => ['required', 'string', 'max:500']]);

        if (! $this->isEditingStage($project)) {
            return back()->withErrors([
                'result_folder' => 'Hasil edit hanya bisa diimpor setelah klien mengirim pilihan dan sebelum proyek ditandai selesai.',
            ]);
        }

        $folderId = $drive->folderIdFromInput($request->input('result_folder'));

        if (! $folderId) {
            return back()->withErrors(['result_folder' => 'Link folder tidak dikenali. Tempel link folder dari Google Drive.']);
        }

        try {
            $user = $request->user();
            $folderName = $drive->folderName($user, $folderId);
            $files = $drive->listImages($user, $folderId);
        } catch (RuntimeException $e) {
            return back()->withErrors(['result_folder' => $e->getMessage()]);
        }

        if (count($files) === 0) {
            return back()->withErrors(['result_folder' => 'Folder "'.$folderName.'" tidak berisi gambar.']);
        }

        $existing = $project->deliverables()->pluck('drive_file_id')->all();

        $rows = collect($files)
            ->reject(fn ($file) => in_array($file['id'], $existing, true))
            ->map(fn ($file) => [
                'project_id' => $project->id,
                'drive_file_id' => $file['id'],
                'file_name' => $file['name'],
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->values()
            ->all();

        Deliverable::insert($rows);

        if ($project->status === ProjectStatus::Submitted) {
            $project->update(['status' => ProjectStatus::Editing]);
        }

        return back()->with('status', count($rows).' foto hasil edit diimpor dari folder "'.$folderName.'".');
    }

    public function finish(Project $project)
    {
        $this->authorizeOwner($project);

        if (! $this->isEditingStage($project)) {
            return back()->with('status', 'Proyek ini tidak sedang dalam tahap pengeditan.');
        }

        if (! $project->deliverables()->exists()) {
            return back()->withErrors(['result_folder' => 'Impor hasil edit dulu sebelum menandai selesai.']);
        }

        $project->update(['status' => ProjectStatus::Done]);

        return back()->with('status', 'Proyek ditandai selesai. Klien sekarang bisa mengunduh hasil dari link galerinya.');
    }

    // ---------- Klien (publik, lewat token) ----------

    public function thumb(string $token, Deliverable $deliverable, GoogleDriveService $drive)
    {
        $project = $this->findDoneProject($token, $deliverable);

        $path = 'thumbs/d'.$deliverable->id.'.jpg';
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            try {
                $bytes = $drive->thumbnail($project->user, $deliverable->drive_file_id);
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

    public function download(string $token, Deliverable $deliverable, GoogleDriveService $drive)
    {
        $project = $this->findDoneProject($token, $deliverable);

        try {
            $upstream = $drive->download($project->user, $deliverable->drive_file_id);
        } catch (RuntimeException $e) {
            abort(502, 'Gagal mengambil file dari Drive. Coba lagi sebentar lagi.');
        }

        $stream = $upstream->getBody();

        $headers = [
            'Content-Type' => $upstream->getHeaderLine('Content-Type') ?: 'application/octet-stream',
        ];

        if ($length = $upstream->getHeaderLine('Content-Length')) {
            $headers['Content-Length'] = $length;
        }

        return response()->streamDownload(function () use ($stream) {
            while (! $stream->eof()) {
                echo $stream->read(65536);

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            }
        }, $deliverable->file_name, $headers);
    }

    public function downloadAll(string $token, GoogleDriveService $drive)
    {
        $project = $this->doneProject($token);

        $items = $project->deliverables()->orderBy('file_name')->get();

        abort_if($items->isEmpty(), 404);

        $user = $project->user;
        $zipName = str($project->title)->slug()->append('-hasil-edit.zip')->toString();

        return response()->stream(function () use ($items, $drive, $user) {
            // Mengemas banyak foto bisa lebih lama dari batas waktu bawaan PHP
            set_time_limit(0);

            $zip = new ZipStream(
                sendHttpHeaders: false,
                flushOutput: true,
                defaultCompressionMethod: CompressionMethod::STORE,
            );

            $used = [];
            $failed = [];

            foreach ($items as $item) {
                $name = $this->uniqueName($item->file_name, $used);

                try {
                    $upstream = $drive->download($user, $item->drive_file_id);
                    $resource = StreamWrapper::getResource($upstream->getBody());

                    $zip->addFileFromStream(fileName: $name, stream: $resource);

                    fclose($resource);
                } catch (Throwable $e) {
                    report($e);
                    $failed[] = $item->file_name;
                }
            }

            if ($failed) {
                $zip->addFile(
                    fileName: 'GAGAL-DIUNDUH.txt',
                    data: "File berikut gagal diambil dari Drive. Silakan unduh satuan dari halaman galeri:\n\n"
                        .implode("\n", $failed)."\n",
                );
            }

            $zip->finish();
        }, 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$zipName.'"',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    // ---------- Pembantu ----------

    private function doneProject(string $token): Project
    {
        $project = Project::where('share_token', $token)->firstOrFail();

        abort_if($project->status !== ProjectStatus::Done, 404);

        return $project;
    }

    private function findDoneProject(string $token, Deliverable $deliverable): Project
    {
        $project = $this->doneProject($token);

        abort_if($deliverable->project_id !== $project->id, 404);

        return $project;
    }

    /**
     * Nama file di dalam ZIP tidak boleh kembar. Nama kembar diberi nomor.
     */
    private function uniqueName(string $name, array &$used): string
    {
        $name = str_replace(['/', '\\'], '_', $name);

        $base = pathinfo($name, PATHINFO_FILENAME);
        $ext = pathinfo($name, PATHINFO_EXTENSION);

        $candidate = $name;
        $n = 1;

        while (isset($used[strtolower($candidate)])) {
            $n++;
            $candidate = $base.' ('.$n.')'.($ext !== '' ? '.'.$ext : '');
        }

        $used[strtolower($candidate)] = true;

        return $candidate;
    }

    private function isEditingStage(Project $project): bool
    {
        return in_array($project->status, [ProjectStatus::Submitted, ProjectStatus::Editing], true);
    }

    private function authorizeOwner(Project $project): void
    {
        abort_if($project->user_id !== auth()->id(), 403);
    }
}