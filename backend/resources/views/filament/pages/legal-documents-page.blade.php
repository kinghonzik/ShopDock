<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit" icon="lucide-save">
            {{ __('shopdock.admin.legal_documents.actions.save') }}
        </x-filament::button>
    </form>
</x-filament-panels::page>
