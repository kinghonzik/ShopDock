<?php

namespace App\Filament\Pages;

use App\Models\LegacySetting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class StoreConfigurationPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 999;

    protected static ?string $slug = 'konfigurace-obchodu';

    protected static string $view = 'filament.pages.store-configuration-page';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill($this->getFormData());
    }

    public function getTitle(): string
    {
        return __('shopdock.admin.store_configuration.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('shopdock.admin.store_configuration.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('lunarpanel::global.sections.settings');
    }

    public function getSubheading(): ?string
    {
        return __('shopdock.admin.store_configuration.subheading');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.company'))
                    ->schema([
                        Forms\Components\TextInput::make('company_name')
                            ->label(__('shopdock.admin.store_configuration.fields.company_name'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company_legal_name')
                            ->label(__('shopdock.admin.store_configuration.fields.company_legal_name'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company_ico')
                            ->label(__('shopdock.admin.store_configuration.fields.company_ico'))
                            ->maxLength(32),
                        Forms\Components\TextInput::make('company_dic')
                            ->label(__('shopdock.admin.store_configuration.fields.company_dic'))
                            ->maxLength(32),
                        Forms\Components\TextInput::make('company_street')
                            ->label(__('shopdock.admin.store_configuration.fields.company_street'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company_city')
                            ->label(__('shopdock.admin.store_configuration.fields.company_city'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company_zip')
                            ->label(__('shopdock.admin.store_configuration.fields.company_zip'))
                            ->maxLength(32),
                        Forms\Components\TextInput::make('company_country')
                            ->label(__('shopdock.admin.store_configuration.fields.company_country'))
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.contact'))
                    ->schema([
                        Forms\Components\TextInput::make('contact_phone')
                            ->label(__('shopdock.admin.store_configuration.fields.contact_phone'))
                            ->tel()
                            ->maxLength(64),
                        Forms\Components\TextInput::make('mail_from')
                            ->label(__('shopdock.admin.store_configuration.fields.mail_from'))
                            ->email()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('notification_emails')
                            ->label(__('shopdock.admin.store_configuration.fields.notification_emails'))
                            ->rows(4)
                            ->helperText(__('shopdock.admin.store_configuration.fields.notification_emails_help')),
                    ])
                    ->columns(2),
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.social'))
                    ->schema([
                        Forms\Components\TextInput::make('facebook_url')
                            ->label(__('shopdock.admin.store_configuration.fields.facebook_url'))
                            ->url()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('instagram_url')
                            ->label(__('shopdock.admin.store_configuration.fields.instagram_url'))
                            ->url()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.payments'))
                    ->schema([
                        Forms\Components\TextInput::make('bank_account')
                            ->label(__('shopdock.admin.store_configuration.fields.bank_account'))
                            ->maxLength(64),
                        Forms\Components\TextInput::make('bank_iban')
                            ->label(__('shopdock.admin.store_configuration.fields.bank_iban'))
                            ->maxLength(64),
                        Forms\Components\TextInput::make('bank_bic')
                            ->label(__('shopdock.admin.store_configuration.fields.bank_bic'))
                            ->maxLength(64),
                        Forms\Components\Toggle::make('qr_payments_enabled')
                            ->label(__('shopdock.admin.store_configuration.fields.qr_payments_enabled'))
                            ->inline(false),
                        Forms\Components\Textarea::make('qr_payment_note')
                            ->label(__('shopdock.admin.store_configuration.fields.qr_payment_note'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.catalogue'))
                    ->schema([
                        Forms\Components\ToggleButtons::make('store_mode')
                            ->label(__('shopdock.admin.store_configuration.fields.store_mode'))
                            ->inline()
                            ->options([
                                LegacySetting::MODE_CATALOG => __('shopdock.admin.store_mode.catalog'),
                                LegacySetting::MODE_SHOP => __('shopdock.admin.store_mode.shop'),
                            ])
                            ->colors([
                                LegacySetting::MODE_CATALOG => 'primary',
                                LegacySetting::MODE_SHOP => 'primary',
                            ])
                            ->icons([
                                LegacySetting::MODE_CATALOG => 'heroicon-o-book-open',
                                LegacySetting::MODE_SHOP => 'heroicon-o-shopping-bag',
                            ])
                            ->default(LegacySetting::MODE_CATALOG)
                            ->required()
                            ->helperText(__('shopdock.admin.store_configuration.fields.store_mode_help'))
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('info_message')
                            ->label(__('shopdock.admin.store_configuration.fields.info_message'))
                            ->rows(4)
                            ->columnSpanFull(),
                        Forms\Components\ToggleButtons::make('catalog_source')
                            ->label(__('shopdock.admin.store_configuration.fields.catalog_source'))
                            ->inline()
                            ->options([
                                LegacySetting::SOURCE_LIVE => __('shopdock.admin.catalog_source.live'),
                                LegacySetting::SOURCE_STATIC => __('shopdock.admin.catalog_source.static'),
                            ])
                            ->colors([
                                LegacySetting::SOURCE_LIVE => 'warning',
                                LegacySetting::SOURCE_STATIC => 'success',
                            ])
                            ->icons([
                                LegacySetting::SOURCE_LIVE => 'heroicon-o-bolt',
                                LegacySetting::SOURCE_STATIC => 'heroicon-o-archive-box',
                            ])
                            ->default(LegacySetting::SOURCE_LIVE)
                            ->required()
                            ->helperText(__('shopdock.admin.store_configuration.fields.catalog_source_help'))
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make(__('shopdock.admin.store_configuration.sections.seo'))
                    ->schema([
                        Forms\Components\TextInput::make('default_meta_title')
                            ->label(__('shopdock.admin.store_configuration.fields.default_meta_title'))
                            ->maxLength(255),
                        Forms\Components\Textarea::make('default_meta_description')
                            ->label(__('shopdock.admin.store_configuration.fields.default_meta_description'))
                            ->rows(4)
                            ->columnSpanFull(),
                    ])
                    ->columns(1),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        LegacySetting::setStoreMode((string) ($state['store_mode'] ?? LegacySetting::MODE_CATALOG));
        LegacySetting::setCatalogSource((string) ($state['catalog_source'] ?? LegacySetting::SOURCE_LIVE));

        $settings = [
            'companyName' => $state['company_name'] ?? null,
            'companyLegalName' => $state['company_legal_name'] ?? null,
            'companyIco' => $state['company_ico'] ?? null,
            'companyDic' => $state['company_dic'] ?? null,
            'companyStreet' => $state['company_street'] ?? null,
            'companyCity' => $state['company_city'] ?? null,
            'companyZip' => $state['company_zip'] ?? null,
            'companyCountry' => $state['company_country'] ?? null,
            'contactPhone' => $state['contact_phone'] ?? null,
            'mailFrom' => $state['mail_from'] ?? null,
            'mails' => $this->lines($state['notification_emails'] ?? null),
            'linkFacebook' => $state['facebook_url'] ?? null,
            'linkInstagram' => $state['instagram_url'] ?? null,
            'accNumber' => $state['bank_account'] ?? null,
            'bankIban' => $state['bank_iban'] ?? null,
            'bankBic' => $state['bank_bic'] ?? null,
            'qrPaymentsEnabled' => (bool) ($state['qr_payments_enabled'] ?? false),
            'qrPaymentNote' => $state['qr_payment_note'] ?? null,
            'infoMsg' => $state['info_message'] ?? null,
            'defaultMetaTitle' => $state['default_meta_title'] ?? null,
            'defaultMetaDescription' => $state['default_meta_description'] ?? null,
        ];

        foreach ($settings as $key => $value) {
            LegacySetting::putValue($key, $value);
        }

        Notification::make()
            ->success()
            ->title(__('shopdock.admin.store_configuration.notifications.saved'))
            ->send();
    }

    protected function getFormData(): array
    {
        return [
            'store_mode' => LegacySetting::currentStoreMode(),
            'catalog_source' => LegacySetting::currentCatalogSource(),
            'company_name' => LegacySetting::getValue('companyName'),
            'company_legal_name' => LegacySetting::getValue('companyLegalName'),
            'company_ico' => LegacySetting::getValue('companyIco'),
            'company_dic' => LegacySetting::getValue('companyDic'),
            'company_street' => LegacySetting::getValue('companyStreet'),
            'company_city' => LegacySetting::getValue('companyCity'),
            'company_zip' => LegacySetting::getValue('companyZip'),
            'company_country' => LegacySetting::getValue('companyCountry'),
            'contact_phone' => LegacySetting::getValue('contactPhone'),
            'mail_from' => LegacySetting::getValue('mailFrom'),
            'notification_emails' => implode(PHP_EOL, (array) LegacySetting::getValue('mails', [])),
            'facebook_url' => LegacySetting::getValue('linkFacebook'),
            'instagram_url' => LegacySetting::getValue('linkInstagram'),
            'bank_account' => LegacySetting::getValue('accNumber'),
            'bank_iban' => LegacySetting::getValue('bankIban'),
            'bank_bic' => LegacySetting::getValue('bankBic'),
            'qr_payments_enabled' => (bool) LegacySetting::getValue('qrPaymentsEnabled', false),
            'qr_payment_note' => LegacySetting::getValue('qrPaymentNote'),
            'info_message' => LegacySetting::getValue('infoMsg'),
            'default_meta_title' => LegacySetting::getValue('defaultMetaTitle'),
            'default_meta_description' => LegacySetting::getValue('defaultMetaDescription'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function lines(?string $value): array
    {
        if (! is_string($value) || blank($value)) {
            return [];
        }

        return collect(preg_split('/[\r\n,;]+/', $value) ?: [])
            ->map(fn (string $item) => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
