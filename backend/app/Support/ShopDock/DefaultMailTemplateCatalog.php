<?php

namespace App\Support\ShopDock;

class DefaultMailTemplateCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function templates(): array
    {
        return [
            [
                'key' => 'order-awaiting-payment',
                'label' => [
                    'cs' => 'Objednavka prijata',
                    'en' => 'Order received',
                ],
                'subject' => [
                    'cs' => 'Objednavka :reference byla prijata',
                    'en' => 'Order :reference has been received',
                ],
                'heading' => [
                    'cs' => 'Objednavka :reference byla prijata',
                    'en' => 'Order :reference has been received',
                ],
                'intro' => [
                    'cs' => 'Dekujeme za objednavku. Jakmile ji pripravime k dalsimu kroku, dame vam vedet.',
                    'en' => 'Thank you for your order. We will keep you posted as it moves forward.',
                ],
                'body' => [
                    'cs' => "Objednavku jsme v poradku prijali a predali ke zpracovani.\n\nNize najdete strucnou rekapitulaci objednavky vcetne vybranych polozek a celkove castky. Pokud by bylo potreba cokoliv upravit, ozvete se nam co nejdrive odpovedi na tento e-mail.",
                    'en' => "We have successfully received your order and passed it to processing.\n\nBelow you will find a short recap including the ordered items and total amount. If you need to adjust anything, simply reply to this email as soon as possible.",
                ],
                'footer' => [
                    'cs' => 'Pokud budete cokoliv potrebovat, staci odpovedet na tento e-mail.',
                    'en' => 'If you need anything else, simply reply to this email.',
                ],
                'action_label' => null,
                'position' => 10,
            ],
            [
                'key' => 'order-payment-offline',
                'label' => [
                    'cs' => 'Platebni pokyny',
                    'en' => 'Payment instructions',
                ],
                'subject' => [
                    'cs' => 'Platebni pokyny k objednavce :reference',
                    'en' => 'Payment instructions for order :reference',
                ],
                'heading' => [
                    'cs' => 'Platebni pokyny k objednavce :reference',
                    'en' => 'Payment instructions for order :reference',
                ],
                'intro' => [
                    'cs' => 'Objednavka je evidovana a ceka na offline uhradu. Nize najdete zakladni prehled.',
                    'en' => 'Your order is registered and currently waiting for an offline payment.',
                ],
                'body' => [
                    'cs' => "Jakmile platbu prijmeme, objednavku posuneme k expedici.\n\nPokud budete platit bankovnim prevodem nebo QR platbou, doporucujeme uvest spravny variabilni symbol a castku podle instrukci v objednavce, aby bylo sparovani co nejrychlejsi.",
                    'en' => "Once we receive the payment, we will move the order to dispatch.\n\nIf you are paying by bank transfer or QR payment, we recommend using the correct reference and amount from your order so the payment can be matched quickly.",
                ],
                'footer' => [
                    'cs' => 'Po prijeti platby vas budeme informovat o dalsim postupu.',
                    'en' => 'We will let you know once the payment has been recorded.',
                ],
                'action_label' => null,
                'position' => 20,
            ],
            [
                'key' => 'order-payment-received',
                'label' => [
                    'cs' => 'Platba prijata',
                    'en' => 'Payment received',
                ],
                'subject' => [
                    'cs' => 'Platba k objednavce :reference byla prijata',
                    'en' => 'Payment received for order :reference',
                ],
                'heading' => [
                    'cs' => 'Platba k objednavce :reference byla prijata',
                    'en' => 'Payment received for order :reference',
                ],
                'intro' => [
                    'cs' => 'Platbu mame v poradku zaevidovanou. Objednavku posouvame k expedici.',
                    'en' => 'We have successfully recorded your payment and will prepare the shipment next.',
                ],
                'body' => [
                    'cs' => "Dekujeme, platba dorazila v poradku.\n\nTed objednavku pripravujeme k odeslani. Jakmile bude zasilka predana dopravci nebo priprava dokoncena, dame vam znovu vedet.",
                    'en' => "Thank you, your payment has been recorded successfully.\n\nWe are now preparing the order for shipment. As soon as the package is handed over to the carrier or the preparation is finished, we will update you again.",
                ],
                'footer' => [
                    'cs' => 'O dalsi zmene stavu vas budeme znovu informovat.',
                    'en' => 'We will update you again once the order moves to the next step.',
                ],
                'action_label' => null,
                'position' => 30,
            ],
            [
                'key' => 'order-dispatched',
                'label' => [
                    'cs' => 'Objednavka odeslana',
                    'en' => 'Order dispatched',
                ],
                'subject' => [
                    'cs' => 'Objednavka :reference byla odeslana',
                    'en' => 'Order :reference has been dispatched',
                ],
                'heading' => [
                    'cs' => 'Objednavka :reference byla odeslana',
                    'en' => 'Order :reference has been dispatched',
                ],
                'intro' => [
                    'cs' => 'Objednavka je na ceste. Nize najdete zakladni prehled o zasilce.',
                    'en' => 'Your order is on the way. Here is a quick summary of the shipment.',
                ],
                'body' => [
                    'cs' => "Objednavku jsme odeslali a mela by k vam dorazit podle zvolene dopravy.\n\nPokud se doruceni zdrzi nebo budete potrebovat doplnit informace k zasilce, muzete nam kdykoliv odepsat na tento e-mail.",
                    'en' => "Your order has been dispatched and should arrive according to the shipping option you selected.\n\nIf the delivery is delayed or you need more information about the shipment, feel free to reply to this email at any time.",
                ],
                'footer' => [
                    'cs' => 'Dekujeme za duveru a prejeme prijemne pouzivani produktu.',
                    'en' => 'Thank you for your trust and enjoy your products.',
                ],
                'action_label' => null,
                'position' => 40,
            ],
            [
                'key' => 'auth-password-reset',
                'label' => [
                    'cs' => 'Reset hesla',
                    'en' => 'Password reset',
                ],
                'subject' => [
                    'cs' => 'Obnova hesla pro vas ucet',
                    'en' => 'Password reset for your account',
                ],
                'heading' => [
                    'cs' => 'Obnova hesla',
                    'en' => 'Password reset',
                ],
                'intro' => [
                    'cs' => 'Obdrzeli jsme zadost o nastaveni noveho hesla. Pokud jste ji neposlali vy, tento e-mail muzete ignorovat.',
                    'en' => 'We received a request to reset your password. If this was not you, you can ignore this email.',
                ],
                'body' => [
                    'cs' => "Pro nastaveni noveho hesla pouzijte tlacitko nize.\n\nOdkaz je jednorazovy a casove omezeny. Pokud jste o obnovu hesla nezadali, neni potreba delat nic dalsiho.",
                    'en' => "Use the button below to set a new password.\n\nThe link is single-use and time-limited. If you did not request a password reset, you do not need to do anything else.",
                ],
                'footer' => [
                    'cs' => 'Odkaz je casove omezeny. Pokud vyprsi, vyzadejte si obnovu hesla znovu.',
                    'en' => 'The link is time-limited. If it expires, request a new password reset.',
                ],
                'action_label' => [
                    'cs' => 'Nastavit nove heslo',
                    'en' => 'Set a new password',
                ],
                'position' => 50,
            ],
        ];
    }
}
