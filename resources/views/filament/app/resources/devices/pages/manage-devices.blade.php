<x-filament-panels::page>
    {{ $this->table }}

    <x-filament::modal
        id="device-pin-modal"
        width="3xl"
        :close-by-clicking-away="false"
        :close-by-escaping="false"
        :close-button="false">
        <x-slot name="heading">
            {{ __('devices.pin_heading') }}
        </x-slot>

        @include('filament.app.resources.devices.pin-modal', [
        'pin' => $generatedPin,
        ])

        <x-slot name="footerActions">
            <x-filament::button wire:click="closePinModal" color="primary">
                {{ __('actions.close') }}
            </x-filament::button>
        </x-slot>
    </x-filament::modal>
</x-filament-panels::page>