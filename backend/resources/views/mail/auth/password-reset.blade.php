<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0; padding:0; background:#f5f1ea; color:#2f241c; font-family:Arial, Helvetica, sans-serif;">
    <div style="max-width:700px; margin:0 auto; padding:32px 20px;">
        <div style="background:#ffffff; border:1px solid #eadfce; border-radius:16px; overflow:hidden;">
            <div style="padding:24px 28px; background:#fff7eb; border-bottom:1px solid #eadfce;">
                <div style="font-size:12px; letter-spacing:0.08em; text-transform:uppercase; color:#8b6b3f; margin-bottom:8px;">
                    {{ config('app.name') }}
                </div>
                <h1 style="margin:0; font-size:28px; line-height:1.2; color:#2f241c;">{{ $heading }}</h1>
                <p style="margin:12px 0 0; font-size:16px; line-height:1.6; color:#59493c;">
                    {{ $intro }}
                </p>
            </div>

            <div style="padding:24px 28px;">
                <p style="margin:0 0 20px; font-size:15px; color:#59493c;">
                    {{ __('shopdock.mail.defaults.greeting', ['name' => $user->name ?: __('shopdock.mail.defaults.customer_name')]) }}
                </p>

                @if(filled($body))
                    <div style="margin:0 0 24px; font-size:14px; line-height:1.8; color:#4d4036;">
                        {!! nl2br(e($body)) !!}
                    </div>
                @endif

                @if(filled($actionUrl) && filled($actionLabel))
                    <div style="margin:0 0 24px;">
                        <a href="{{ $actionUrl }}" style="display:inline-block; background:#c98a2f; color:#ffffff; text-decoration:none; padding:14px 20px; border-radius:10px; font-weight:700;">
                            {{ $actionLabel }}
                        </a>
                    </div>
                @endif

                <p style="margin:0 0 12px; font-size:14px; line-height:1.7; color:#4d4036;">
                    {{ __('shopdock.mail.auth.password_reset.manual_url') }}
                </p>

                <div style="margin:0 0 24px; padding:16px 18px; background:#fcf8f2; border:1px solid #eadfce; border-radius:12px; font-size:13px; line-height:1.7; color:#4d4036; word-break:break-all;">
                    {{ $actionUrl }}
                </div>

                @if(filled($footer))
                    <p style="margin:0; font-size:14px; line-height:1.7; color:#6f6154;">
                        {{ $footer }}
                    </p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
