<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Proyek</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6">
                <a href="{{ route('projects.create') }}"
                   class="inline-block mb-4 rounded bg-gray-800 px-4 py-2 text-sm text-white">+ Proyek baru</a>

                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="py-2">Proyek</th>
                            <th>Klien</th>
                            <th>Dipilih</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projects as $project)
                            <tr class="border-b">
                                <td class="py-2">
                                    <a href="{{ route('projects.show', $project) }}" class="text-blue-600">{{ $project->title }}</a>
                                </td>
                                <td>{{ $project->client->name }}</td>
                                <td>{{ $project->selections_count }}/{{ $project->edit_quota }}</td>
                                <td>{{ $project->status->label() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-gray-500">Belum ada proyek.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>