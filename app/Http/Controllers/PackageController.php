<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index()
    {
        $packages = auth()->user()->packages()->latest()->get();

        return view('packages.index', compact('packages'));
    }

    public function create()
    {
        return view('packages.create');
    }

    public function store(Request $request)
    {
        auth()->user()->packages()->create($this->validated($request));

        return redirect()->route('packages.index')->with('status', 'Paket berhasil ditambahkan.');
    }

    public function edit(Package $package)
    {
        $this->authorizeOwner($package);

        return view('packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package)
    {
        $this->authorizeOwner($package);
        $package->update($this->validated($request));

        return redirect()->route('packages.index')->with('status', 'Paket berhasil diperbarui.');
    }

    public function destroy(Package $package)
    {
        $this->authorizeOwner($package);
        $package->delete();

        return redirect()->route('packages.index')->with('status', 'Paket dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'edit_quota' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'integer', 'min:0'],
        ]);
    }

    private function authorizeOwner(Package $package): void
    {
        abort_if($package->user_id !== auth()->id(), 403);
    }
}