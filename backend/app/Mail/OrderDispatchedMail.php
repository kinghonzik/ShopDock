<?php

namespace App\Mail;

class OrderDispatchedMail extends BaseOrderStatusMail
{
    protected function templateKey(): string
    {
        return 'order-dispatched';
    }
}
