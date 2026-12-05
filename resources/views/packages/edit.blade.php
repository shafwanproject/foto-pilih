<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit paket</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('packages.update', $package) }}" class="bg-white shadow sm:rounded-lg p-6">
                @method('PUT')
                @include('packages._form')
            </form>
        </div>
    </div>
</x-app-layout>