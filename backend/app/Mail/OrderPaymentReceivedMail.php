<?php

namespace App\Mail;

class OrderPaymentReceivedMail extends BaseOrderStatusMail
{
    protected function templateKey(): string
    {
        return 'order-payment-received';
    }
}
