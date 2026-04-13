<?php

namespace App\Mail;

use App\Support\ShopDock\MailTemplateResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Lunar\Models\Order;

abstract class BaseOrderStatusMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Order $order,
        public ?string $content = null,
    ) {}

    abstract protected function templateKey(): string;

    public function build(): static
    {
        $customerName = trim(collect([
            $this->order->billingAddress?->first_name,
            $this->order->billingAddress?->last_name,
        ])->filter()->join(' '));

        $template = app(MailTemplateResolver::class)->resolve($this->templateKey(), [
            'reference' => $this->order->reference,
            'name' => $customerName ?: __('shopdock.mail.defaults.customer_name'),
            'app_name' => config('app.name'),
        ]);

        return $this
            ->subject($template['subject'])
            ->view('mail.orders.status')
            ->with([
                'order' => $this->order,
                'content' => $this->content,
                'heading' => $template['heading'],
                'intro' => $template['intro'],
                'body' => $template['body'],
                'footer' => $template['footer'],
                'actionLabel' => $template['action_label'],
                'actionUrl' => null,
            ]);
    }
}
