<?php

namespace App\Filament\Pages;

use App\Models\LegacyDocument;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class LegalDocumentsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'lucide-file-text';

    protected static ?int $navigationSort = 90;

    protected static ?string $slug = 'pravni-texty';

    protected static string $view = 'filament.pages.legal-documents-page';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->getFormData());
    }

    public function getTitle(): string
    {
        return __('shopdock.admin.legal_documents.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.legal_documents.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.settings');
    }

    public function getSubheading(): ?string
    {
        return __('shopdock.admin.legal_documents.subheading');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('shopdock.admin.legal_documents.sections.conditions'))
                    ->description(__('shopdock.admin.legal_documents.sections.conditions_description'))
                    ->schema([
                        Forms\Components\TextInput::make('conditions_title')
                            ->label(__('shopdock.admin.legal_documents.fields.title'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\RichEditor::make('conditions_content_html')
                            ->label(__('shopdock.admin.legal_documents.fields.content'))
                            ->required()
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'strike',
                                'h2',
                                'h3',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                                'link',
                                'undo',
                                'redo',
                            ]),
                    ])
                    ->columns(1),
                Forms\Components\Section::make(__('shopdock.admin.legal_documents.sections.gdpr'))
                    ->description(__('shopdock.admin.legal_documents.sections.gdpr_description'))
                    ->schema([
                        Forms\Components\TextInput::make('gdpr_title')
                            ->label(__('shopdock.admin.legal_documents.fields.title'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\RichEditor::make('gdpr_content_html')
                            ->label(__('shopdock.admin.legal_documents.fields.content'))
                            ->required()
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'strike',
                                'h2',
                                'h3',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                                'link',
                                'undo',
                                'redo',
                            ]),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        LegacyDocument::query()->getModel()->getConnection()->transaction(function () use ($state): void {
            $this->upsertDocument(
                key: 'conditions',
                title: (string) $state['conditions_title'],
                contentHtml: (string) $state['conditions_content_html'],
            );

            $this->upsertDocument(
                key: 'gdpr',
                title: (string) $state['gdpr_title'],
                contentHtml: (string) $state['gdpr_content_html'],
            );
        });

        Notification::make()
            ->success()
            ->title(__('shopdock.admin.legal_documents.notifications.saved'))
            ->send();
    }

    protected function getFormData(): array
    {
        $documents = LegacyDocument::query()
            ->whereIn('key', ['conditions', 'gdpr'])
            ->get()
            ->keyBy('key');

        return [
            'conditions_title' => (string) ($documents->get('conditions')->title ?? __('shopdock.admin.legal_documents.defaults.conditions_title')),
            'conditions_content_html' => (string) ($documents->get('conditions')->content_html ?? ''),
            'gdpr_title' => (string) ($documents->get('gdpr')->title ?? __('shopdock.admin.legal_documents.defaults.gdpr_title')),
            'gdpr_content_html' => (string) ($documents->get('gdpr')->content_html ?? ''),
        ];
    }

    protected function upsertDocument(string $key, string $title, string $contentHtml): void
    {
        LegacyDocument::query()->updateOrCreate(
            ['key' => $key],
            [
                'title' => $title,
                'content_html' => $contentHtml,
            ],
        );
    }
}
