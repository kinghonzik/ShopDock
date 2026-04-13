<?php

namespace App\Mail;

class OrderAwaitingPaymentMail extends BaseOrderStatusMail
{
    protected function templateKey(): string
    {
        return 'order-awaiting-payment';
    }
}
