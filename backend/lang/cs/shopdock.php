<?php

return [
    'admin' => [
        'product_lines' => [
            'title' => 'Produktove rady',
            'navigation_label' => 'Produktove rady',
            'subheading' => 'Prehled produktovych rad z Lunaru napojenych na znacky a produkty.',
            'columns' => [
                'line_name' => 'Rada',
                'brands' => 'Znacka',
                'description' => 'Popis',
                'products_count' => 'Produktu',
            ],
            'filters' => [
                'brand' => 'Znacka',
            ],
            'actions' => [
                'edit' => 'Upravit',
                'products' => 'Produkty',
            ],
            'empty' => 'Zadne produktove rady',
        ],
        'locale' => [
            'cs' => 'Cesky',
            'en' => 'English',
        ],
        'navigation' => [
            'commerce' => 'Obchod',
            'content' => 'Obsah a komunikace',
        ],
        'store_mode' => [
            'label' => 'Rezim',
            'catalog' => 'Katalog',
            'shop' => 'E-shop',
        ],
        'store_configuration' => [
            'title' => 'Konfigurace obchodu',
            'navigation_label' => 'Konfigurace obchodu',
            'subheading' => 'Centralni nastaveni obchodu, kontaktu, platebnich udaju a textu pro storefront.',
            'sections' => [
                'company' => 'Firma a fakturacni udaje',
                'contact' => 'Kontakt a notifikace',
                'social' => 'Socialni site',
                'payments' => 'Platby a QR',
                'catalogue' => 'Katalog a storefront',
                'seo' => 'SEO a metadata',
            ],
            'fields' => [
                'company_name' => 'Nazev pro storefront',
                'company_legal_name' => 'Oficialni nazev firmy',
                'company_ico' => 'ICO',
                'company_dic' => 'DIC',
                'company_street' => 'Ulice a cislo popisne',
                'company_city' => 'Mesto',
                'company_zip' => 'PSC',
                'company_country' => 'Stat',
                'contact_phone' => 'Telefon',
                'mail_from' => 'Odesilaci e-mail',
                'notification_emails' => 'Notifikacni e-maily',
                'notification_emails_help' => 'Jeden e-mail na radek nebo oddelene carkou.',
                'facebook_url' => 'Facebook URL',
                'instagram_url' => 'Instagram URL',
                'bank_account' => 'Cislo uctu',
                'bank_iban' => 'IBAN',
                'bank_bic' => 'BIC / SWIFT',
                'qr_payments_enabled' => 'Povolit QR platby',
                'qr_payment_note' => 'Poznamka k QR platbe',
                'store_mode' => 'Rezim webu',
                'store_mode_help' => 'Katalog skryje objednavkove flow. E-shop povoli nakupni a objednavkove kroky na frontendu.',
                'info_message' => 'Informacni zprava pro storefront',
                'default_meta_title' => 'Vychozi meta titulek',
                'default_meta_description' => 'Vychozi meta popis',
            ],
            'actions' => [
                'save' => 'Ulozit konfiguraci',
            ],
            'notifications' => [
                'saved' => 'Konfigurace obchodu byla ulozena.',
            ],
        ],
        'two_factor_settings' => 'Nastaveni 2FA',
        'dashboard' => [
            'customers_yaxis' => 'Pocet zakazniku',
        ],
        'products' => [
            'columns' => [
                'variants_count' => 'Variant',
            ],
        ],
        'filters' => [
            'navigation_label' => 'Filtry',
            'singular_label' => 'Filtr',
            'plural_label' => 'Filtry',
            'sections' => [
                'group' => 'Skupina filtru',
            ],
            'fields' => [
                'name_cs' => 'Nazev (CZ)',
                'name_en' => 'Nazev (EN)',
                'handle' => 'Handle',
                'selection_mode' => 'Typ vyberu',
                'position' => 'Pozice',
                'is_public' => 'Zobrazit na frontendu',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Nazev',
                'value_name' => 'Hodnota',
                'handle' => 'Handle',
                'selection_mode' => 'Vyber',
                'values_count' => 'Hodnot',
                'products_count' => 'Produktu',
                'is_public' => 'Verejne',
            ],
            'selection_modes' => [
                'single' => 'Jedna hodnota',
                'multiple' => 'Vice hodnot',
            ],
            'values' => [
                'title' => 'Hodnoty filtru',
            ],
            'validation' => [
                'handle_unique' => 'Tento handle uz v ramci skupiny existuje.',
            ],
            'product' => [
                'section_title' => 'Filtry pro storefront',
                'section_description' => 'Vyber hodnoty, podle kterych pujde produkt filtrovat na verejne casti webu.',
            ],
        ],
        'badges' => [
            'navigation_label' => 'Stitky',
            'singular_label' => 'Stitek',
            'plural_label' => 'Stitky',
            'sections' => [
                'badge' => 'Stitek',
            ],
            'fields' => [
                'name_cs' => 'Nazev (CZ)',
                'name_en' => 'Nazev (EN)',
                'handle' => 'Handle',
                'position' => 'Pozice',
                'is_public' => 'Zobrazit na frontendu',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Nazev',
                'handle' => 'Handle',
                'products_count' => 'Produktu',
                'is_public' => 'Verejne',
            ],
            'actions' => [
                'sync_defaults' => 'Obnovit vychozi stitky',
            ],
            'product' => [
                'section_title' => 'Stitky pro storefront',
                'section_description' => 'Vyber stitky, ktere se maji zobrazovat na kartach a detailech produktu.',
                'field_label' => 'Stitky',
            ],
        ],
        'shipping_methods' => [
            'navigation_label' => 'Dopravy',
            'singular_label' => 'Doprava',
            'plural_label' => 'Dopravy',
            'sections' => [
                'method' => 'Metoda dopravy',
            ],
            'fields' => [
                'name_cs' => 'Nazev (CZ)',
                'name_en' => 'Nazev (EN)',
                'description_cs' => 'Popis (CZ)',
                'description_en' => 'Popis (EN)',
                'handle' => 'Handle',
                'price' => 'Cena',
                'position' => 'Pozice',
                'is_active' => 'Aktivni',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Nazev',
                'handle' => 'Handle',
                'price' => 'Cena',
                'payment_methods_count' => 'Plateb',
                'is_active' => 'Aktivni',
            ],
        ],
        'payment_methods' => [
            'navigation_label' => 'Platby',
            'singular_label' => 'Platba',
            'plural_label' => 'Platby',
            'sections' => [
                'method' => 'Metoda platby',
                'instructions' => 'Instrukce po objednavce',
                'shipping' => 'Povolene dopravy',
            ],
            'fields' => [
                'name_cs' => 'Nazev (CZ)',
                'name_en' => 'Nazev (EN)',
                'description_cs' => 'Popis (CZ)',
                'description_en' => 'Popis (EN)',
                'instructions_cs' => 'Instrukce (CZ)',
                'instructions_en' => 'Instrukce (EN)',
                'handle' => 'Handle',
                'price' => 'Poplatek',
                'position' => 'Pozice',
                'is_active' => 'Aktivni',
                'shipping_methods' => 'Povolene dopravy',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Nazev',
                'handle' => 'Handle',
                'price' => 'Poplatek',
                'shipping_methods_count' => 'Doprav',
                'is_active' => 'Aktivni',
            ],
        ],
        'legal_documents' => [
            'title' => 'Pravni texty',
            'navigation_label' => 'Pravni texty',
            'subheading' => 'Sprava obchodnich podminek a GDPR textu pro storefront API.',
            'sections' => [
                'conditions' => 'Obchodni podminky',
                'conditions_description' => 'Tento obsah se muze zobrazovat na verejne casti webu jako stranka obchodnich podminek.',
                'gdpr' => 'GDPR',
                'gdpr_description' => 'Tento obsah se muze zobrazovat na verejne casti webu jako stranka ochrany osobnich udaju.',
            ],
            'fields' => [
                'title' => 'Nadpis',
                'content' => 'Obsah',
            ],
            'actions' => [
                'save' => 'Ulozit zmeny',
            ],
            'notifications' => [
                'saved' => 'Pravni texty byly ulozeny.',
            ],
            'defaults' => [
                'conditions_title' => 'Obchodni podminky',
                'gdpr_title' => 'Ochrana osobnich udaju',
            ],
        ],
        'mail_templates' => [
            'navigation_label' => 'Email sablony',
            'singular_label' => 'Email sablona',
            'plural_label' => 'Email sablony',
            'sections' => [
                'template' => 'Zaklad sablony',
                'content' => 'Obsah sablony',
            ],
            'fields' => [
                'key' => 'Klic',
                'position' => 'Pozice',
                'is_active' => 'Aktivni',
                'label_cs' => 'Nazev (CZ)',
                'label_en' => 'Nazev (EN)',
                'subject_cs' => 'Predmet (CZ)',
                'subject_en' => 'Predmet (EN)',
                'heading_cs' => 'Nadpis (CZ)',
                'heading_en' => 'Nadpis (EN)',
                'intro_cs' => 'Uvod (CZ)',
                'intro_en' => 'Uvod (EN)',
                'body_cs' => 'Hlavni text (CZ)',
                'body_en' => 'Hlavni text (EN)',
                'footer_cs' => 'Paticka (CZ)',
                'footer_en' => 'Paticka (EN)',
                'action_label_cs' => 'Text tlacitka (CZ)',
                'action_label_en' => 'Text tlacitka (EN)',
                'placeholders' => 'Pouzitelne promene',
                'placeholders_help' => ':reference, :name, :app_name, :email, :minutes, :action_url',
            ],
            'columns' => [
                'position' => '#',
                'label' => 'Nazev',
                'key' => 'Klic',
                'is_active' => 'Aktivni',
            ],
            'actions' => [
                'sync_defaults' => 'Obnovit vychozi vzory',
                'back' => 'Zpet na sablony',
            ],
        ],
    ],
    'orders' => [
        'statuses' => [
            'awaiting-payment' => 'Ceka na platbu',
            'awaiting_payment' => 'Ceka na platbu',
            'payment-offline' => 'Platba offline',
            'payment_offline' => 'Platba offline',
            'payment-received' => 'Platba prijata',
            'payment_received' => 'Platba prijata',
            'dispatched' => 'Odeslano',
        ],
    ],
    'auth' => [
        'messages' => [
            'validation_failed' => 'Formular obsahuje chyby.',
            'invalid_credentials' => 'Neplatny e-mail nebo heslo.',
            'logout_success' => 'Odhlaseni probehlo v poradku.',
            'password_reset_sent' => 'Pokud ucet existuje, poslali jsme na e-mail odkaz pro obnovu hesla.',
            'password_reset_throttled' => 'Odkaz pro obnovu hesla uz byl nedavno odeslan. Zkuste to prosim za chvili znovu.',
            'password_reset_invalid' => 'Odkaz pro obnovu hesla je neplatny nebo uz expiroval.',
            'password_reset_success' => 'Heslo bylo uspesne zmeneno.',
        ],
    ],
    'mail' => [
        'defaults' => [
            'greeting' => 'Dobry den, :name,',
            'customer_name' => 'zakazniku',
        ],
        'orders' => [
            'summary_heading' => 'Shrnuti objednavky',
            'items_heading' => 'Polozky objednavky',
            'fields' => [
                'reference' => 'Cislo objednavky',
                'status' => 'Stav',
                'total' => 'Celkem',
                'shipping' => 'Doprava',
            ],
        ],
        'auth' => [
            'password_reset' => [
                'manual_url' => 'Pokud tlacitko nefunguje, zkopirujte si do prohlizece tento odkaz:',
            ],
        ],
    ],
    'activity_log' => [
        'common' => [
            'added' => 'Pridano',
            'removed' => 'Odebrano',
        ],
        'product_filters' => [
            'updated' => 'Byly upraveny filtry produktu.',
        ],
        'product_badges' => [
            'updated' => 'Byly upraveny stitky produktu.',
        ],
    ],
];
