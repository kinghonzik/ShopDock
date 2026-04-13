<?php

namespace App\Mail;

class OrderOfflinePaymentInstructionsMail extends BaseOrderStatusMail
{
    protected function templateKey(): string
    {
        return 'order-payment-offline';
    }
}
