<?php

namespace App\Providers;

use App\Filament\Pages\LegalDocumentsPage;
use App\Filament\Pages\ProductLinesPage;
use App\Filament\Pages\StoreConfigurationPage;
use App\Filament\Resources\BadgeResource;
use App\Filament\Resources\FilterGroupResource;
use App\Filament\Resources\MailTemplateResource;
use App\Filament\Resources\PaymentMethodResource;
use App\Filament\Resources\ShippingMethodResource;
use App\Http\Middleware\SetAdminLocale;
use App\Lunar\ActivityLog\ProductBadgesUpdate;
use App\Lunar\ActivityLog\ProductFiltersUpdate;
use App\Lunar\Extensions\DashboardExtension;
use App\Lunar\Extensions\EditProductPageExtension;
use App\Lunar\Extensions\ProductResourceExtension;
use App\Lunar\Extensions\ProductTypeResourceExtension;
use App\Lunar\FieldTypes\TranslatedText as ShopDockTranslatedTextFieldType;
use App\Lunar\Shipping\ShopDockShippingMethods;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedAverageOrderValueChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedNewVsReturningCustomersChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedOrdersSalesChart;
use App\Lunar\Filament\Widgets\Dashboard\Orders\LocalizedOrderTotalsChart;
use App\Models\Badge;
use App\Models\FilterValue;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\ServiceProvider;
use Lunar\Base\ShippingModifiers;
use Lunar\Admin\Filament\Resources\ActivityResource;
use Lunar\Admin\Filament\Resources\BrandResource;
use Lunar\Admin\Filament\Resources\CurrencyResource;
use Lunar\Admin\Filament\Resources\CustomerGroupResource;
use Lunar\Admin\Filament\Resources\CustomerResource;
use Lunar\Admin\Filament\Resources\DiscountResource;
use Lunar\Admin\Filament\Resources\LanguageResource;
use Lunar\Admin\Filament\Resources\OrderResource;
use Lunar\Admin\Filament\Pages\Dashboard;
use Lunar\Admin\Filament\Resources\ProductResource;
use Lunar\Admin\Filament\Resources\ProductResource\Pages\EditProduct;
use Lunar\Admin\Filament\Resources\ProductTypeResource;
use Lunar\Admin\Filament\Resources\StaffResource;
use Lunar\Admin\Filament\Resources\TaxClassResource;
use Lunar\Admin\Filament\Resources\TaxRateResource;
use Lunar\Admin\Filament\Resources\TaxZoneResource;
use Lunar\Admin\Support\Facades\ActivityLog as LunarActivityLog;
use Lunar\Admin\Support\Facades\AttributeData;
use Lunar\Admin\Support\Facades\LunarPanel;
use Lunar\FieldTypes\TranslatedText as CoreTranslatedTextFieldType;
use Lunar\Models\Product as LunarProduct;
use Stephenjude\FilamentTwoFactorAuthentication\TwoFactorAuthenticationPlugin;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        LunarPanel::extensions([
            Dashboard::class => DashboardExtension::class,
            ProductResource::class => ProductResourceExtension::class,
            ProductTypeResource::class => ProductTypeResourceExtension::class,
            EditProduct::class => EditProductPageExtension::class,
        ]);

        LunarPanel::panel(function (Panel $panel): Panel {
            $panel = $panel
                ->path('admin')
                ->spaUrlExceptions(fn (): array => [
                    route('admin-locale.switch', ['locale' => 'cs']),
                    route('admin-locale.switch', ['locale' => 'en']),
                ])
                ->brandName('ShopDock')
                ->brandLogo(asset('vendor/shopdock/shopdock-logo.svg'))
                ->darkModeBrandLogo(asset('vendor/shopdock/shopdock-logo-dark.svg'))
                ->favicon(asset('vendor/shopdock/shopdock-icon.svg'))
                ->brandLogoHeight('2rem')
                ->maxContentWidth(MaxWidth::Full)
                ->colors([
                    'primary' => Color::Amber,
                ])
                ->middleware([
                    SetAdminLocale::class,
                ], true)
                ->pages([
                    LegalDocumentsPage::class,
                    ProductLinesPage::class,
                    StoreConfigurationPage::class,
                ])
                ->resources([
                    BadgeResource::class,
                    FilterGroupResource::class,
                    MailTemplateResource::class,
                    ShippingMethodResource::class,
                    PaymentMethodResource::class,
                ])
                ->widgets([
                    LocalizedOrderTotalsChart::class,
                    LocalizedOrdersSalesChart::class,
                    LocalizedAverageOrderValueChart::class,
                    LocalizedNewVsReturningCustomersChart::class,
                ])
                ->userMenuItems([
                    MenuItem::make()
                        ->label(fn (): string => __('shopdock.admin.locale.cs'))
                        ->icon('heroicon-o-language')
                        ->color(fn (): string => app()->getLocale() === 'cs' ? 'primary' : 'gray')
                        ->sort(-110)
                        ->url(fn (): string => route('admin-locale.switch', ['locale' => 'cs'])),
                    MenuItem::make()
                        ->label(fn (): string => __('shopdock.admin.locale.en'))
                        ->icon('heroicon-o-language')
                        ->color(fn (): string => app()->getLocale() === 'en' ? 'primary' : 'gray')
                        ->sort(-109)
                        ->url(fn (): string => route('admin-locale.switch', ['locale' => 'en'])),
                ])
                ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                    return self::buildNavigation($builder);
                });

            if ($panel->hasPlugin('filament-two-factor-authentication')) {
                $plugin = $panel->getPlugin('filament-two-factor-authentication');

                if ($plugin instanceof TwoFactorAuthenticationPlugin) {
                    $plugin->addTwoFactorMenuItem(label: 'shopdock.admin.two_factor_settings');
                }
            }

            return $panel;
        })->register();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app(ShippingModifiers::class)->add(ShopDockShippingMethods::class);

        AttributeData::registerFieldType(CoreTranslatedTextFieldType::class, ShopDockTranslatedTextFieldType::class);

        LunarActivityLog::addRender(LunarProduct::class, ProductFiltersUpdate::class);
        LunarActivityLog::addRender(LunarProduct::class, ProductBadgesUpdate::class);

        LunarProduct::resolveRelationUsing('shopdockFilterValues', function (LunarProduct $product) {
            return $product->belongsToMany(
                FilterValue::class,
                'shopdock_filter_value_product',
                'product_id',
                'filter_value_id'
            )->withTimestamps();
        });

        LunarProduct::resolveRelationUsing('shopdockBadges', function (LunarProduct $product) {
            return $product->belongsToMany(
                Badge::class,
                'shopdock_badge_product',
                'product_id',
                'badge_id'
            )->withTimestamps();
        });
    }

    protected static function buildNavigation(NavigationBuilder $builder): NavigationBuilder
    {
        return $builder
            ->items(
                Dashboard::canAccess() && Dashboard::shouldRegisterNavigation()
                    ? Dashboard::getNavigationItems()
                    : []
            )
            ->groups([
                self::makeNavigationGroup(
                    __('lunarpanel::global.sections.catalog'),
                    [
                        ProductResource::class,
                        BrandResource::class,
                        ProductLinesPage::class,
                        FilterGroupResource::class,
                        BadgeResource::class,
                    ]
                ),
                self::makeNavigationGroup(
                    __('shopdock.admin.navigation.commerce'),
                    [
                        OrderResource::class,
                        CustomerResource::class,
                        DiscountResource::class,
                        ShippingMethodResource::class,
                        PaymentMethodResource::class,
                    ]
                ),
                self::makeNavigationGroup(
                    __('shopdock.admin.navigation.content'),
                    [
                        MailTemplateResource::class,
                        LegalDocumentsPage::class,
                    ]
                ),
                self::makeNavigationGroup(__('lunarpanel::global.sections.settings'), collapsed: true),
            ]);
    }

    /**
     * @param  array<class-string>  $classes
     */
    protected static function makeNavigationGroup(string $label, array $classes = [], bool $collapsed = false): NavigationGroup
    {
        $group = NavigationGroup::make()
            ->label($label);

        if ($classes === []) {
            $classes = self::settingsNavigationClasses();
        }

        $group->items(self::getNavigationItemsForClasses($classes));

        if ($collapsed) {
            $group->collapsed();
        }

        return $group;
    }

    /**
     * @param  array<class-string>  $classes
     * @return array<NavigationItem>
     */
    protected static function getNavigationItemsForClasses(array $classes): array
    {
        return collect($classes)
            ->filter(fn (string $class): bool => $class::canAccess() && $class::shouldRegisterNavigation())
            ->flatMap(fn (string $class): array => $class::getNavigationItems())
            ->values()
            ->all();
    }

    /**
     * @return array<class-string>
     */
    protected static function settingsNavigationClasses(): array
    {
        return [
            CurrencyResource::class,
            LanguageResource::class,
            CustomerGroupResource::class,
            TaxClassResource::class,
            TaxRateResource::class,
            TaxZoneResource::class,
            StaffResource::class,
            ActivityResource::class,
            StoreConfigurationPage::class,
        ];
    }
}
