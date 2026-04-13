<?php

namespace App\Mail;

use App\Models\User;
use App\Support\ShopDock\MailTemplateResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $token,
    ) {}

    public function build(): static
    {
        $resetUrl = rtrim(config('shopdock.storefront_url'), '/').'/'.ltrim(config('shopdock.password_reset_path'), '/');
        $resetUrl .= '?token='.urlencode($this->token).'&email='.urlencode($this->user->email);

        $template = app(MailTemplateResolver::class)->resolve('auth-password-reset', [
            'name' => $this->user->name ?: __('shopdock.mail.defaults.customer_name'),
            'email' => $this->user->email,
            'app_name' => config('app.name'),
            'action_url' => $resetUrl,
            'minutes' => (string) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
        ]);

        return $this
            ->subject($template['subject'])
            ->view('mail.auth.password-reset')
            ->with([
                'user' => $this->user,
                'heading' => $template['heading'],
                'intro' => $template['intro'],
                'body' => $template['body'],
                'footer' => $template['footer'],
                'actionLabel' => $template['action_label'],
                'actionUrl' => $resetUrl,
            ]);
    }
}
