<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tampilan studio</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="rounded bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('studio.update') }}"
                  class="bg-white shadow sm:rounded-lg p-6"
                  x-data="{
                      color: @js(old('brand_color', $user->brand_color ?: '#a8643f')),
                      ink(c) {
                          const n = parseInt(c.slice(1), 16);
                          const lum = (0.299 * Math.floor(n / 65536) + 0.587 * (Math.floor(n / 256) % 256) + 0.114 * (n % 256)) / 255;
                          return lum > 0.65 ? '#2b2118' : '#ffffff';
                      }
                  }">
                @csrf
                @method('PUT')

                <p class="mb-5 text-sm text-gray-500">
                    Pengaturan ini tampil di halaman galeri yang dibuka klien.
                </p>

                <div>
                    <x-input-label for="studio_name" value="Nama studio" />
                    <x-text-input id="studio_name" name="studio_name" type="text" class="mt-1 block w-full"
                        maxlength="60" placeholder="Misal: Lumen Photography"
                        :value="old('studio_name', $user->studio_name)" />
                    <x-input-error :messages="$errors->get('studio_name')" class="mt-2" />
                </div>

                <div class="mt-5">
                    <x-input-label for="brand_color" value="Warna aksen" />

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @foreach (['#a8643f', '#8a6f47', '#6b7f5e', '#3f6a7a', '#8c4a5a', '#2f2a26'] as $preset)
                            <button type="button"
                                    @click="color = '{{ $preset }}'"
                                    class="h-8 w-8 rounded-full border-2"
                                    :class="color === '{{ $preset }}' ? 'border-gray-900' : 'border-white shadow'"
                                    style="background: {{ $preset }}"
                                    aria-label="Pilih warna {{ $preset }}"></button>
                        @endforeach

                        <input id="brand_color" name="brand_color" type="color" x-model="color"
                               class="h-8 w-12 cursor-pointer rounded border">
                        <span class="text-xs text-gray-500" x-text="color"></span>
                    </div>

                    <x-input-error :messages="$errors->get('brand_color')" class="mt-2" />
                </div>

                <div class="mt-5">
                    <p class="mb-2 text-xs text-gray-500">Pratinjau tombol di galeri klien</p>
                    <span class="inline-block rounded-lg px-4 py-2 text-sm font-semibold"
                          :style="`background: ${color}; color: ${ink(color)}`">Kirim Pilihan</span>
                </div>

                <div class="mt-6">
                    <x-primary-button>Simpan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>