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
                @php
                    $customerName = trim(collect([
                        $order->billingAddress?->first_name,
                        $order->billingAddress?->last_name,
                    ])->filter()->join(' '));
                @endphp

                @if($customerName)
                    <p style="margin:0 0 20px; font-size:15px; color:#59493c;">
                        {{ __('shopdock.mail.defaults.greeting', ['name' => $customerName]) }}
                    </p>
                @endif

                @if(filled($content))
                    <div style="margin:0 0 24px; padding:16px 18px; background:#fcf8f2; border:1px solid #eadfce; border-radius:12px; font-size:14px; line-height:1.7; color:#4d4036;">
                        {!! nl2br(e($content)) !!}
                    </div>
                @endif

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

                <h2 style="margin:0 0 12px; font-size:18px; color:#2f241c;">{{ __('shopdock.mail.orders.summary_heading') }}</h2>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin-bottom:24px;">
                    <tr>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; color:#7b6b5b;">{{ __('shopdock.mail.orders.fields.reference') }}</td>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; text-align:right; font-weight:700;">{{ $order->reference }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; color:#7b6b5b;">{{ __('shopdock.mail.orders.fields.status') }}</td>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; text-align:right;">{{ __('shopdock.orders.statuses.' . str_replace('-', '_', $order->status)) }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; color:#7b6b5b;">{{ __('shopdock.mail.orders.fields.total') }}</td>
                        <td style="padding:10px 0; border-bottom:1px solid #efe6db; text-align:right; font-weight:700;">{{ $order->total->formatted() }}</td>
                    </tr>
                    @if($order->shippingAddress?->shipping_option)
                        <tr>
                            <td style="padding:10px 0; border-bottom:1px solid #efe6db; color:#7b6b5b;">{{ __('shopdock.mail.orders.fields.shipping') }}</td>
                            <td style="padding:10px 0; border-bottom:1px solid #efe6db; text-align:right;">{{ $order->shippingAddress->shipping_option }}</td>
                        </tr>
                    @endif
                </table>

                <h2 style="margin:0 0 12px; font-size:18px; color:#2f241c;">{{ __('shopdock.mail.orders.items_heading') }}</h2>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
                    @foreach($order->productLines as $line)
                        <tr>
                            <td style="padding:12px 0; border-bottom:1px solid #efe6db;">
                                <div style="font-weight:700; color:#2f241c;">{{ $line->description }}</div>
                                @if($line->option)
                                    <div style="margin-top:4px; font-size:13px; color:#7b6b5b;">{{ $line->option }}</div>
                                @endif
                                @if($line->identifier)
                                    <div style="margin-top:4px; font-size:12px; color:#9b8c7c;">SKU: {{ $line->identifier }}</div>
                                @endif
                            </td>
                            <td style="padding:12px 0; border-bottom:1px solid #efe6db; text-align:right; white-space:nowrap;">
                                <div>{{ $line->quantity }}x</div>
                                <div style="margin-top:4px; font-weight:700;">{{ $line->total->formatted() }}</div>
                            </td>
                        </tr>
                    @endforeach
                </table>

                @if(filled($footer))
                    <p style="margin:24px 0 0; font-size:14px; line-height:1.7; color:#6f6154;">
                        {{ $footer }}
                    </p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
