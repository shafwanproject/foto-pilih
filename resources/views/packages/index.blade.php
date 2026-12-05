<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Paket</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow sm:rounded-lg p-6">
                <a href="{{ route('packages.create') }}"
                   class="inline-block mb-4 rounded bg-gray-800 px-4 py-2 text-sm text-white">+ Paket baru</a>

                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="py-2">Nama</th>
                            <th>Kuota edit</th>
                            <th>Harga</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($packages as $package)
                            <tr class="border-b">
                                <td class="py-2">{{ $package->name }}</td>
                                <td>{{ $package->edit_quota }} foto</td>
                                <td>Rp {{ number_format($package->price, 0, ',', '.') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('packages.edit', $package) }}" class="text-blue-600">Edit</a>
                                    <form method="POST" action="{{ route('packages.destroy', $package) }}"
                                          class="inline" onsubmit="return confirm('Hapus paket ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="ml-2 text-red-600">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-4 text-gray-500">Belum ada paket.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>