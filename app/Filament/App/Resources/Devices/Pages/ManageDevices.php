<?php

namespace App\Filament\App\Resources\Devices\Pages;

use App\Filament\App\Resources\Devices\DeviceResource;
use App\Models\Device;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDevices extends ManageRecords
{
    protected static string $resource = DeviceResource::class;

    protected string $view = 'filament.app.resources.devices.pages.manage-devices';

    public ?string $generatedPin = null;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false)
                ->modalHeading(__('devices.create_heading'))
                ->modalSubmitActionLabel(__('devices.create_button'))
                ->after(function (Device $record): void {
                    $this->showGeneratedPin($record->issuePairingPin());
                }),
        ];
    }

    public function showGeneratedPin(string $pin): void
    {
        $this->generatedPin = $pin;

        $this->dispatch('device-pin-generated', pin: $pin);
        $this->dispatch('open-modal', id: 'device-pin-modal');
    }

    public function closePinModal(): void
    {
        $this->generatedPin = null;

        $this->dispatch('device-pin-generated', pin: '');
        $this->dispatch('close-modal', id: 'device-pin-modal');
    }
}
