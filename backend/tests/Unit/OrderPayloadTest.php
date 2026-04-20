<?php

namespace Tests\Unit;

use App\Support\Storefront\OrderPayload;
use Lunar\Models\Order;
use ReflectionMethod;
use Tests\TestCase;

class OrderPayloadTest extends TestCase
{
    public function test_it_prefers_localized_storefront_status_labels(): void
    {
        $order = new Order();
        $order->status = 'awaiting-payment';
        $order->status_label = 'Awaiting Payment';

        $method = new ReflectionMethod(OrderPayload::class, 'statusLabel');
        $method->setAccessible(true);

        $this->assertSame('Ceka na platbu', $method->invoke(null, $order));
    }
}
