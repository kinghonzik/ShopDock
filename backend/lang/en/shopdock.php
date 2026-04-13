<?php

return [
    'admin' => [
        'product_lines' => [
            'title' => 'Product lines',
            'navigation_label' => 'Product lines',
            'subheading' => 'Overview of Lunar product lines linked to brands and products.',
            'columns' => [
                'line_name' => 'Line',
                'brands' => 'Brand',
                'description' => 'Description',
                'products_count' => 'Products',
            ],
            'filters' => [
                'brand' => 'Brand',
            ],
            'actions' => [
                'edit' => 'Edit',
                'products' => 'Products',
            ],
            'empty' => 'No product lines',
        ],
        'locale' => [
            'cs' => 'Czech',
            'en' => 'English',
        ],
        'navigation' => [
            'commerce' => 'Commerce',
            'content' => 'Content & communication',
        ],
        'store_mode' => [
            'label' => 'Mode',
            'catalog' => 'Catalog',
            'shop' => 'Shop',
        ],
        'store_configuration' => [
            'title' => 'Store configuration',
            'navigation_label' => 'Store configuration',
            'subheading' => 'Central store settings for contact, payment details and storefront content.',
            'sections' => [
                'company' => 'Company and billing details',
                'contact' => 'Contact and notifications',
                'social' => 'Social media',
                'payments' => 'Payments and QR',
                'catalogue' => 'Catalogue and storefront',
                'seo' => 'SEO and metadata',
            ],
            'fields' => [
                'company_name' => 'Storefront company name',
                'company_legal_name' => 'Legal company name',
                'company_ico' => 'Company ID',
                'company_dic' => 'VAT ID',
                'company_street' => 'Street and number',
                'company_city' => 'City',
                'company_zip' => 'ZIP code',
                'company_country' => 'Country',
                'contact_phone' => 'Phone',
                'mail_from' => 'From email',
                'notification_emails' => 'Notification emails',
                'notification_emails_help' => 'One email per line or separated by commas.',
                'facebook_url' => 'Facebook URL',
                'instagram_url' => 'Instagram URL',
                'bank_account' => 'Bank account',
                'bank_iban' => 'IBAN',
                'bank_bic' => 'BIC / SWIFT',
                'qr_payments_enabled' => 'Enable QR payments',
                'qr_payment_note' => 'QR payment note',
                'store_mode' => 'Site mode',
                'store_mode_help' => 'Catalog mode hides ordering flow. Shop mode enables shopping and checkout flows on the storefront.',
                'info_message' => 'Storefront info message',
                'default_meta_title' => 'Default meta title',
                'default_meta_description' => 'Default meta description',
            ],
            'actions' => [
                'save' => 'Save configuration',
            ],
            'notifications' => [
                'saved' => 'Store configuration has been saved.',
            ],
        ],
        'two_factor_settings' => '2FA Settings',
        'dashboard' => [
            'customers_yaxis' => '# Customers',
        ],
        'products' => [
            'columns' => [
                'variants_count' => 'Variants',
            ],
        ],
        'filters' => [
            'navigation_label' => 'Filters',
            'singular_label' => 'Filter',
            'plural_label' => 'Filters',
            'sections' => [
                'group' => 'Filter group',
            ],
            'fields' => [
                'name_cs' => 'Name (CZ)',
                'name_en' => 'Name (EN)',
                'handle' => 'Handle',
                'selection_mode' => 'Selection mode',
                'position' => 'Position',
                'is_public' => 'Visible on storefront',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Name',
                'value_name' => 'Value',
                'handle' => 'Handle',
                'selection_mode' => 'Selection',
                'values_count' => 'Values',
                'products_count' => 'Products',
                'is_public' => 'Public',
            ],
            'selection_modes' => [
                'single' => 'Single value',
                'multiple' => 'Multiple values',
            ],
            'values' => [
                'title' => 'Filter values',
            ],
            'validation' => [
                'handle_unique' => 'This handle already exists in the selected group.',
            ],
            'product' => [
                'section_title' => 'Storefront filters',
                'section_description' => 'Pick the values that should be available for storefront filtering.',
            ],
        ],
        'badges' => [
            'navigation_label' => 'Badges',
            'singular_label' => 'Badge',
            'plural_label' => 'Badges',
            'sections' => [
                'badge' => 'Badge',
            ],
            'fields' => [
                'name_cs' => 'Name (CZ)',
                'name_en' => 'Name (EN)',
                'handle' => 'Handle',
                'position' => 'Position',
                'is_public' => 'Visible on storefront',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Name',
                'handle' => 'Handle',
                'products_count' => 'Products',
                'is_public' => 'Public',
            ],
            'actions' => [
                'sync_defaults' => 'Restore default badges',
            ],
            'product' => [
                'section_title' => 'Storefront badges',
                'section_description' => 'Pick the labels that should be visible on product cards and product detail.',
                'field_label' => 'Badges',
            ],
        ],
        'shipping_methods' => [
            'navigation_label' => 'Shipping',
            'singular_label' => 'Shipping method',
            'plural_label' => 'Shipping methods',
            'sections' => [
                'method' => 'Shipping method',
            ],
            'fields' => [
                'name_cs' => 'Name (CZ)',
                'name_en' => 'Name (EN)',
                'description_cs' => 'Description (CZ)',
                'description_en' => 'Description (EN)',
                'handle' => 'Handle',
                'price' => 'Price',
                'position' => 'Position',
                'is_active' => 'Active',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Name',
                'handle' => 'Handle',
                'price' => 'Price',
                'payment_methods_count' => 'Payments',
                'is_active' => 'Active',
            ],
        ],
        'payment_methods' => [
            'navigation_label' => 'Payments',
            'singular_label' => 'Payment method',
            'plural_label' => 'Payment methods',
            'sections' => [
                'method' => 'Payment method',
                'instructions' => 'Post-order instructions',
                'shipping' => 'Allowed shipping methods',
            ],
            'fields' => [
                'name_cs' => 'Name (CZ)',
                'name_en' => 'Name (EN)',
                'description_cs' => 'Description (CZ)',
                'description_en' => 'Description (EN)',
                'instructions_cs' => 'Instructions (CZ)',
                'instructions_en' => 'Instructions (EN)',
                'handle' => 'Handle',
                'price' => 'Fee',
                'position' => 'Position',
                'is_active' => 'Active',
                'shipping_methods' => 'Allowed shipping methods',
            ],
            'columns' => [
                'position' => '#',
                'name' => 'Name',
                'handle' => 'Handle',
                'price' => 'Fee',
                'shipping_methods_count' => 'Shipping',
                'is_active' => 'Active',
            ],
        ],
        'legal_documents' => [
            'title' => 'Legal documents',
            'navigation_label' => 'Legal documents',
            'subheading' => 'Manage storefront terms and GDPR content.',
            'sections' => [
                'conditions' => 'Terms and conditions',
                'conditions_description' => 'This content can be shown on the public storefront as the terms page.',
                'gdpr' => 'GDPR',
                'gdpr_description' => 'This content can be shown on the public storefront as the privacy page.',
            ],
            'fields' => [
                'title' => 'Title',
                'content' => 'Content',
            ],
            'actions' => [
                'save' => 'Save changes',
            ],
            'notifications' => [
                'saved' => 'Legal documents have been saved.',
            ],
            'defaults' => [
                'conditions_title' => 'Terms and conditions',
                'gdpr_title' => 'Privacy policy',
            ],
        ],
        'mail_templates' => [
            'navigation_label' => 'Email templates',
            'singular_label' => 'Email template',
            'plural_label' => 'Email templates',
            'sections' => [
                'template' => 'Template settings',
                'content' => 'Template content',
            ],
            'fields' => [
                'key' => 'Key',
                'position' => 'Position',
                'is_active' => 'Active',
                'label_cs' => 'Label (CZ)',
                'label_en' => 'Label (EN)',
                'subject_cs' => 'Subject (CZ)',
                'subject_en' => 'Subject (EN)',
                'heading_cs' => 'Heading (CZ)',
                'heading_en' => 'Heading (EN)',
                'intro_cs' => 'Intro (CZ)',
                'intro_en' => 'Intro (EN)',
                'body_cs' => 'Main text (CZ)',
                'body_en' => 'Main text (EN)',
                'footer_cs' => 'Footer (CZ)',
                'footer_en' => 'Footer (EN)',
                'action_label_cs' => 'Button label (CZ)',
                'action_label_en' => 'Button label (EN)',
                'placeholders' => 'Available placeholders',
                'placeholders_help' => ':reference, :name, :app_name, :email, :minutes, :action_url',
            ],
            'columns' => [
                'position' => '#',
                'label' => 'Label',
                'key' => 'Key',
                'is_active' => 'Active',
            ],
            'actions' => [
                'sync_defaults' => 'Restore default samples',
                'back' => 'Back to templates',
            ],
        ],
    ],
    'orders' => [
        'statuses' => [
            'awaiting-payment' => 'Awaiting payment',
            'awaiting_payment' => 'Awaiting payment',
            'payment-offline' => 'Payment offline',
            'payment_offline' => 'Payment offline',
            'payment-received' => 'Payment received',
            'payment_received' => 'Payment received',
            'dispatched' => 'Dispatched',
        ],
    ],
    'auth' => [
        'messages' => [
            'validation_failed' => 'The form contains errors.',
            'invalid_credentials' => 'Invalid email or password.',
            'logout_success' => 'You have been logged out successfully.',
            'password_reset_sent' => 'If the account exists, we have sent a password reset link to the email address.',
            'password_reset_throttled' => 'A reset link was sent recently. Please try again in a moment.',
            'password_reset_invalid' => 'The password reset link is invalid or has expired.',
            'password_reset_success' => 'The password has been changed successfully.',
        ],
    ],
    'mail' => [
        'defaults' => [
            'greeting' => 'Hello, :name,',
            'customer_name' => 'customer',
        ],
        'orders' => [
            'summary_heading' => 'Order summary',
            'items_heading' => 'Order items',
            'fields' => [
                'reference' => 'Order reference',
                'status' => 'Status',
                'total' => 'Total',
                'shipping' => 'Shipping',
            ],
        ],
        'auth' => [
            'password_reset' => [
                'manual_url' => 'If the button does not work, copy this URL into your browser:',
            ],
        ],
    ],
    'activity_log' => [
        'common' => [
            'added' => 'Added',
            'removed' => 'Removed',
        ],
        'product_filters' => [
            'updated' => 'Product filters were updated.',
        ],
        'product_badges' => [
            'updated' => 'Product badges were updated.',
        ],
    ],
];
