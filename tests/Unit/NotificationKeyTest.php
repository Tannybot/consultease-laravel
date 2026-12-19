<?php

namespace Tests\Unit;

use App\Models\Auth\WebNotification;
use PHPUnit\Framework\TestCase;

class NotificationKeyTest extends TestCase
{
    public function test_inbox_keys_preserve_short_addresses_and_distinguish_long_common_prefixes(): void
    {
        $address = str_repeat('a', 37).'@example.test';
        $this->assertSame($address, WebNotification::ownerKey($address));
        $first = WebNotification::ownerKey('b'.$address);
        $this->assertSame(50, strlen($first));
        $this->assertNotSame($first, WebNotification::ownerKey('c'.$address));
    }
}
