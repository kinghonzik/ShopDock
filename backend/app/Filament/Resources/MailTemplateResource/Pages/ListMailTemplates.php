<?php

namespace App\Filament\Resources\MailTemplateResource\Pages;

use App\Filament\Resources\MailTemplateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMailTemplates extends ListRecords
{
    protected static string $resource = MailTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncDefaults')
                ->label(__('shopdock.admin.mail_templates.actions.sync_defaults'))
                ->action(fn () => app(\App\Support\ShopDock\SyncMailTemplates::class)->handle()),
        ];
    }
}
