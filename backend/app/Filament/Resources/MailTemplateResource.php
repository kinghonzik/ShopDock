<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MailTemplateResource\Pages;
use App\Models\MailTemplate;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MailTemplateResource extends Resource
{
    protected static ?string $model = MailTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?int $navigationSort = 32;

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.mail_templates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('shopdock.admin.mail_templates.singular_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shopdock.admin.mail_templates.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.settings');
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('shopdock.admin.mail_templates.sections.template'))
                ->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\TextInput::make('key')
                            ->label(__('shopdock.admin.mail_templates.fields.key'))
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\TextInput::make('position')
                            ->label(__('shopdock.admin.mail_templates.fields.position'))
                            ->numeric()
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('shopdock.admin.mail_templates.fields.is_active'))
                            ->default(true),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('label.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.label_cs'))
                            ->required(),
                        Forms\Components\TextInput::make('label.en')
                            ->label(__('shopdock.admin.mail_templates.fields.label_en')),
                    ]),
                ]),
            Forms\Components\Section::make(__('shopdock.admin.mail_templates.sections.content'))
                ->schema([
                    Forms\Components\Placeholder::make('placeholders_help')
                        ->label(__('shopdock.admin.mail_templates.fields.placeholders'))
                        ->content(__('shopdock.admin.mail_templates.fields.placeholders_help')),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('subject.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.subject_cs'))
                            ->required(),
                        Forms\Components\TextInput::make('subject.en')
                            ->label(__('shopdock.admin.mail_templates.fields.subject_en')),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('heading.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.heading_cs'))
                            ->required(),
                        Forms\Components\TextInput::make('heading.en')
                            ->label(__('shopdock.admin.mail_templates.fields.heading_en')),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\Textarea::make('intro.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.intro_cs'))
                            ->rows(4)
                            ->required(),
                        Forms\Components\Textarea::make('intro.en')
                            ->label(__('shopdock.admin.mail_templates.fields.intro_en'))
                            ->rows(4),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\Textarea::make('body.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.body_cs'))
                            ->rows(8),
                        Forms\Components\Textarea::make('body.en')
                            ->label(__('shopdock.admin.mail_templates.fields.body_en'))
                            ->rows(8),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\Textarea::make('footer.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.footer_cs'))
                            ->rows(3),
                        Forms\Components\Textarea::make('footer.en')
                            ->label(__('shopdock.admin.mail_templates.fields.footer_en'))
                            ->rows(3),
                    ]),
                    Forms\Components\Grid::make(2)->schema([
                        Forms\Components\TextInput::make('action_label.cs')
                            ->label(__('shopdock.admin.mail_templates.fields.action_label_cs')),
                        Forms\Components\TextInput::make('action_label.en')
                            ->label(__('shopdock.admin.mail_templates.fields.action_label_en')),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->columns([
                Tables\Columns\TextColumn::make('position')
                    ->label(__('shopdock.admin.mail_templates.columns.position'))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('label.cs')
                    ->label(__('shopdock.admin.mail_templates.columns.label'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('key')
                    ->label(__('shopdock.admin.mail_templates.columns.key'))
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('shopdock.admin.mail_templates.columns.is_active'))
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMailTemplates::route('/'),
            'edit' => Pages\EditMailTemplate::route('/{record}/edit'),
        ];
    }
}
