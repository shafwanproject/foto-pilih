<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $counts = [];
        foreach (ProjectStatus::cases() as $status) {
            $counts[$status->value] = $user->projects()->where('status', $status->value)->count();
        }

        // Proyek yang menunggu tindakan fotografer
        $attention = $user->projects()
            ->with('client')
            ->withCount('selections')
            ->whereIn('status', [ProjectStatus::Submitted->value, ProjectStatus::Editing->value])
            ->orderByDesc('submitted_at')
            ->get();

        $recent = $user->projects()
            ->with('client')
            ->withCount('selections')
            ->latest()
            ->take(5)
            ->get();

        $hasPackages = $user->packages()->exists();

        return view('dashboard', compact('counts', 'attention', 'recent', 'hasPackages'));
    }
}