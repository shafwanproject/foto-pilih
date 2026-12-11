<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Photo;
use App\Models\Project;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->query('status');

        if (! in_array($filter, array_column(ProjectStatus::cases(), 'value'), true)) {
            $filter = null;
        }

        $query = auth()->user()->projects()
            ->with('client')
            ->withCount('selections')
            ->latest();

        if ($filter) {
            $query->where('status', $filter);
        }

        $projects = $query->get();

        $counts = auth()->user()->projects()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('projects.index', compact('projects', 'filter', 'counts'));
    }

    public function create()
    {
        $packages = auth()->user()->packages()->get();

        return view('projects.create', compact('packages'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $data = $request->validate([
            'client_name' => ['required', 'string', 'max:100'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:150'],
            'package_id' => ['required', Rule::exists('packages', 'id')->where('user_id', $user->id)],
        ]);

        $package = $user->packages()->findOrFail($data['package_id']);

        $client = $user->clients()->firstOrCreate([
            'name' => $data['client_name'],
            'whatsapp' => $data['whatsapp'] ?? null,
        ]);

        $project = $user->projects()->create([
            'client_id' => $client->id,
            'package_id' => $package->id,
            'title' => $data['title'],
            'edit_quota' => $package->edit_quota, // salinan kuota
        ]);

        return redirect()->route('projects.show', $project)->with('status', 'Proyek berhasil dibuat.');
    }

    public function show(Project $project)
    {
        $this->authorizeOwner($project);
        $project->load('client', 'package')->loadCount('photos', 'selections');

        $galleryUrl = url('/p/'.$project->share_token);
        $waUrl = $project->client->whatsappUrl(
            "Halo {$project->client->name}, ini link galeri untuk memilih foto: {$galleryUrl}"
        );

        $selectedPhotos = $this->selectedPhotos($project);

        return view('projects.show', compact('project', 'galleryUrl', 'waUrl', 'selectedPhotos'));
    }

    public function importDrive(Request $request, Project $project, GoogleDriveService $drive)
    {
        $this->authorizeOwner($project);

        $request->validate(['folder' => ['required', 'string', 'max:500']]);

        if ($project->isLocked()) {
            return back()->withErrors(['folder' => 'Klien sudah mengirim pilihan. Buka kunci dulu sebelum mengimpor foto.']);
        }

        $folderId = $drive->folderIdFromInput($request->input('folder'));

        if (! $folderId) {
            return back()->withErrors(['folder' => 'Link folder tidak dikenali. Tempel link folder dari Google Drive.']);
        }

        try {
            $user = $request->user();
            $folderName = $drive->folderName($user, $folderId);
            $files = $drive->listImages($user, $folderId);
        } catch (RuntimeException $e) {
            return back()->withErrors(['folder' => $e->getMessage()]);
        }

        if (count($files) === 0) {
            return back()->withErrors(['folder' => 'Folder "'.$folderName.'" tidak berisi gambar.']);
        }

        // Foto dummy dibuang supaya tidak tercampur dengan foto asli
        $project->photos()->whereNull('drive_file_id')->delete();

        $existing = $project->photos()->pluck('drive_file_id')->all();

        // Isi ukuran untuk foto lama yang belum punya (dipakai tata letak galeri)
        $sizesFilled = 0;

        foreach ($files as $file) {
            $w = $file['width'] ?? null;
            $h = $file['height'] ?? null;

            if ($w && $h && in_array($file['id'], $existing, true)) {
                $sizesFilled += $project->photos()
                    ->where('drive_file_id', $file['id'])
                    ->whereNull('width')
                    ->update(['width' => $w, 'height' => $h]);
            }
        }

        $rows = collect($files)
            ->reject(fn ($file) => in_array($file['id'], $existing, true))
            ->map(fn ($file) => [
                'project_id' => $project->id,
                'drive_file_id' => $file['id'],
                'file_name' => $file['name'],
                'width' => $file['width'] ?? null,
                'height' => $file['height'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->values()
            ->all();

        Photo::insert($rows);

        $project->update(['drive_folder_id' => $folderId]);

        $message = count($rows).' foto baru diimpor';

        if ($sizesFilled > 0) {
            $message .= ', '.$sizesFilled.' ukuran foto diperbarui';
        }

        return back()->with('status', $message.' dari folder "'.$folderName.'".');
    }

    public function dummyPhotos(Project $project)
    {
        $this->authorizeOwner($project);

        if ($project->photos()->exists()) {
            return back()->with('status', 'Proyek ini sudah punya foto.');
        }

        // Ukuran bervariasi supaya tata letak bertingkat bisa dicoba tanpa Drive
        $sizes = [[1500, 1000], [1000, 1500], [1200, 1200], [1200, 1500], [1600, 900], [1200, 1600]];

        $rows = collect(range(1, 40))->map(fn ($i) => [
            'project_id' => $project->id,
            'file_name' => sprintf('IMG_%04d.jpg', $i),
            'width' => $sizes[($i - 1) % count($sizes)][0],
            'height' => $sizes[($i - 1) % count($sizes)][1],
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        Photo::insert($rows);

        return back()->with('status', '40 foto dummy dibuat.');
    }

    public function unlock(Project $project)
    {
        $this->authorizeOwner($project);

        if ($project->status !== ProjectStatus::Submitted) {
            return back()->with('status', 'Kunci hanya bisa dibuka saat status "Sudah dipilih".');
        }

        $project->update([
            'status' => ProjectStatus::WaitingSelection,
            'submitted_at' => null,
        ]);

        return back()->with('status', 'Kunci dibuka. Klien bisa mengubah pilihan lagi.');
    }

    public function exportCsv(Project $project)
    {
        $this->authorizeOwner($project);

        $rows = $this->selectedPhotos($project);
        $filename = str($project->title)->slug()->append('-pilihan.csv')->toString();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
            fputcsv($out, ['No', 'Nama file', 'Catatan']);

            foreach ($rows as $i => $selection) {
                fputcsv($out, [$i + 1, $selection->photo->file_name, $selection->note]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function selectedPhotos(Project $project)
    {
        return $project->selections()
            ->with('photo')
            ->get()
            ->sortBy(fn ($selection) => $selection->photo->file_name)
            ->values();
    }

    private function authorizeOwner(Project $project): void
    {
        abort_if($project->user_id !== auth()->id(), 403);
    }
}