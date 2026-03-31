<x-filament-panels::page>
    {{-- Ubah 'submit' menjadi 'save' sesuai method di class PHP --}}
    <form wire:submit="save"> 
        {{ $this->form }}

        <div class="mt-6 flex justify-end">
            <x-filament::button type="submit" size="lg">
                Simpan Branding
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>