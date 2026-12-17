<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\IpAddress;
use PHPUnit\Framework\TestCase;

class SupportIpAddressTest extends TestCase
{
    public function testNetwork()
    {
        $this->assertSame('203.0.113.10', IpAddress::network('203.0.113.10'));
        $this->assertSame('2001:db8:1:2::/64', IpAddress::network('2001:db8:1:2:aaaa::b'));
        $this->assertSame('2001:db8:1:2::/64', IpAddress::network('2001:DB8:1:2::1'));
        $this->assertSame('2001:db8:1:3::/64', IpAddress::network('2001:db8:1:3::b'));
        $this->assertSame('203.0.113.10', IpAddress::network('::ffff:203.0.113.10'));
        $this->assertSame('203.0.113.10', IpAddress::network('::ffff:cb00:710a'));
        $this->assertSame('unknown', IpAddress::network('unknown'));
        $this->assertSame('', IpAddress::network(''));
    }

    public function testNetworkWithPrefixLength()
    {
        $this->assertSame('2001:db8:1:200::/56', IpAddress::network('2001:db8:1:2ff:aaaa::b', 56));
        $this->assertSame('2001:db8:1::/48', IpAddress::network('2001:db8:1:2:aaaa::b', 48));
        $this->assertSame('2001:db8:1:20::/60', IpAddress::network('2001:db8:1:2f:aaaa::b', 60));
        $this->assertSame('2001:db8:1:2:aaaa::b', IpAddress::network('2001:db8:1:2:aaaa::b', 128));
        $this->assertSame('203.0.113.10', IpAddress::network('::ffff:203.0.113.10', 128));
        $this->assertSame('203.0.113.10', IpAddress::network('203.0.113.10', 56));
    }

    public function testNetworkWithDefaultPrefixLength()
    {
        IpAddress::useIpv6PrefixLength(56);

        $this->assertSame('2001:db8:1:200::/56', IpAddress::network('2001:db8:1:2ff:aaaa::b'));
        $this->assertSame('2001:db8:1:2::/64', IpAddress::network('2001:db8:1:2:aaaa::b', 64));

        IpAddress::useIpv6PrefixLength(64);
    }
}
