<?php

namespace Illuminate\Tests\Http\Middleware;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\Ticket;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\IpUtils;

class TrustProxiesTest extends TestCase
{
    /**
     * A list of all proxy headers.
     *
     * @var int
     */
    protected $headerAll = Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PREFIX | Request::HEADER_X_FORWARDED_AWS_ELB;

    /** {@inheritdoc} */
    #[\Override]
    protected function setUp(): void
    {
        unset($_ENV['LARAVEL_CLOUD'], $_SERVER['LARAVEL_CLOUD'], $_ENV['VAPOR_SSM_PATH']);

        parent::setUp();
    }

    /** {@inheritdoc} */
    #[\Override]
    protected function tearDown(): void
    {
        unset($_ENV['LARAVEL_CLOUD'], $_SERVER['LARAVEL_CLOUD'], $_ENV['VAPOR_SSM_PATH']);

        parent::tearDown();
    }

    #[TestWith(['example.on-forge.com', false, false, false])]
    #[TestWith(['example.on-vapor.com', false, false, false])]
    #[TestWith(['example.on-forge.com', true, false, true])]
    #[TestWith(['example.on-vapor.com', false, true, true])]
    #[TestWith(['example.on-forge.com', false, true, false])]
    #[TestWith(['example.on-vapor.com', true, false, false])]
    #[TestWith(['example.com', true, false, false])]
    #[TestWith(['example.com', false, true, false])]
    #[TestWith(['example.on-forge.com.attacker.com', true, false, false])]
    #[TestWith(['example.on-vapor.com.attacker.com', false, true, false])]
    public function test_platform_proxy_detection_requires_matching_environment_and_host($host, $forge, $vapor, $trusted): void
    {
        if ($vapor) {
            $_ENV['VAPOR_SSM_PATH'] = '/vapor/environment';
        }

        $container = Container::getInstance();
        Container::setInstance(new Container)->instance('config', new Repository);

        try {
            $request = $this->createProxiedRequest();
            $request->headers->set('Host', $host);

            if ($forge) {
                $request->server->set('FORGE_SERVER_ID', '123');
            }

            (new TrustProxies)->handle($request, function ($request) use ($host, $trusted): void {
                $this->assertSame($trusted ? ['192.168.10.10'] : [], $request->getTrustedProxies());
                $this->assertSame($trusted ? '173.174.200.38' : '192.168.10.10', $request->ip());
                $this->assertSame($trusted, $request->isSecure());
                $this->assertSame($host, $request->getHost());
                $this->assertSame($trusted ? 443 : 80, $request->getPort());
                $this->assertSame($trusted ? '/prefix' : '', $request->getBaseUrl());
                $this->assertSame($trusted ? null : 'serversforhackers.com', $request->headers->get('X-Forwarded-Host'));
            });
        } finally {
            Container::setInstance($container);
        }
    }

    #[TestWith(['example.on-forge.com'])]
    #[TestWith(['example.on-vapor.com'])]
    public function test_client_supplied_platform_headers_do_not_enable_proxy_trust($host): void
    {
        $container = Container::getInstance();
        Container::setInstance(new Container)->instance('config', new Repository);

        try {
            $request = $this->createProxiedRequest([
                'HTTP_FORGE_SERVER_ID' => '123',
                'HTTP_VAPOR_SSM_PATH' => '/vapor/environment',
            ]);
            $request->headers->set('Host', $host);

            (new TrustProxies)->handle($request, function ($request) use ($host): void {
                $this->assertSame([], $request->getTrustedProxies());
                $this->assertSame('192.168.10.10', $request->ip());
                $this->assertFalse($request->isSecure());
                $this->assertSame('http://'.$host, $request->getSchemeAndHttpHost());
            });
        } finally {
            Container::setInstance($container);
        }
    }

    #[TestWith(['example.on-forge.com', true, false, true])]
    #[TestWith(['example.on-vapor.com', false, true, true])]
    #[TestWith(['example.on-forge.com', false, false, false])]
    #[TestWith(['example.on-vapor.com', false, false, false])]
    public function test_explicit_proxy_configuration_takes_precedence_over_platform_detection($host, $forge, $vapor, $platform): void
    {
        if ($vapor) {
            $_ENV['VAPOR_SSM_PATH'] = '/vapor/environment';
        }

        $container = Container::getInstance();
        Container::setInstance(new Container)->instance('config', new Repository([
            'trustedproxy' => ['proxies' => ['192.168.10.11']],
        ]));

        try {
            $request = $this->createProxiedRequest();
            $request->headers->set('Host', $host);

            if ($forge) {
                $request->server->set('FORGE_SERVER_ID', '123');
            }

            (new TrustProxies)->handle($request, function ($request) use ($platform): void {
                $this->assertSame(['192.168.10.11'], $request->getTrustedProxies());
                $this->assertSame('192.168.10.10', $request->ip());
                $this->assertFalse($request->isSecure());
                $this->assertSame($platform ? null : 'serversforhackers.com', $request->headers->get('X-Forwarded-Host'));
            });
        } finally {
            Container::setInstance($container);
        }
    }

    public function test_laravel_cloud_still_trusts_the_calling_proxy_by_default(): void
    {
        $_SERVER['LARAVEL_CLOUD'] = '1';

        $container = Container::getInstance();
        Container::setInstance(new Container)->instance('config', new Repository);

        try {
            $request = $this->createProxiedRequest();

            (new TrustProxies)->handle($request, function ($request): void {
                $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
                $this->assertSame('173.174.200.38', $request->ip());
                $this->assertTrue($request->isSecure());
                $this->assertSame('serversforhackers.com', $request->getHost());
            });
        } finally {
            Container::setInstance($container);
        }
    }

    /**
     * Test that Symfony does indeed NOT trust X-Forwarded-*
     * headers when not given trusted proxies.
     *
     * This re-tests Symfony's Request class, but hopefully provides
     * some clarify to developers looking at the tests.
     */
    public function test_request_does_not_trust(): void
    {
        $req = $this->createProxiedRequest();

        $this->assertSame('192.168.10.10', $req->getClientIp(), 'Assert untrusted proxy x-forwarded-for header not used');
        $this->assertSame('http', $req->getScheme(), 'Assert untrusted proxy x-forwarded-proto header not used');
        $this->assertSame('localhost', $req->getHost(), 'Assert untrusted proxy x-forwarded-host header not used');
        $this->assertEquals(8888, $req->getPort(), 'Assert untrusted proxy x-forwarded-port header not used');
        $this->assertSame('', $req->getBaseUrl(), 'Assert untrusted proxy x-forwarded-prefix header not used');
    }

    /**
     * Test that Symfony DOES indeed trust X-Forwarded-*
     * headers when given trusted proxies.
     *
     * Again, this re-tests Symfony's Request class.
     */
    public function test_does_trust_trusted_proxy(): void
    {
        $req = $this->createProxiedRequest();
        $req::setTrustedProxies(['192.168.10.10'], $this->headerAll);

        $this->assertSame('173.174.200.38', $req->getClientIp(), 'Assert trusted proxy x-forwarded-for header used');
        $this->assertSame('https', $req->getScheme(), 'Assert trusted proxy x-forwarded-proto header used');
        $this->assertSame('serversforhackers.com', $req->getHost(), 'Assert trusted proxy x-forwarded-host header used');
        $this->assertEquals(443, $req->getPort(), 'Assert trusted proxy x-forwarded-port header used');
        $this->assertSame('/prefix', $req->getBaseUrl(), 'Assert trusted proxy x-forwarded-prefix header used');
    }

    /**
     * Test the next most typical usage of TrustedProxies:
     * Trusted X-Forwarded-For header, wildcard for TrustedProxies.
     */
    public function test_trusted_proxy_sets_trusted_proxies_with_wildcard(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');
        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(), 'Assert trusted proxy x-forwarded-for header used with wildcard proxy setting');
        });
    }

    /**
     * Test the next most typical usage of TrustedProxies:
     * Trusted X-Forwarded-For header, wildcard for TrustedProxies.
     */
    public function test_trusted_proxy_sets_trusted_proxies_with_double_wildcard_for_backwards_compat(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '**');
        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(), 'Assert trusted proxy x-forwarded-for header used with wildcard proxy setting');
        });
    }

    /**
     * Test that the wildcard only trusts the calling proxy in an IPv6 forwarded chain.
     */
    public function test_trusted_proxy_sets_trusted_proxies_with_wildcard_and_ipv6_chain(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');
        $request = $this->createProxiedRequest([
            'REMOTE_ADDR' => '2001:db8::1',
            'HTTP_X_FORWARDED_FOR' => '173.174.200.38, 2001:db8::2, 2001:db8::3',
        ]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame(['2001:db8::1'], $request->getTrustedProxies());
            $this->assertSame('2001:db8::3', $request->getClientIp(),
                'Assert only the calling proxy is trusted with wildcard proxy setting');
        });
    }

    /**
     * Test the next most typical usage of TrustedProxies:
     * Trusted X-Forwarded-For header, REMOTE_ADDR for TrustedProxies.
     */
    public function test_trusted_proxy_sets_trusted_proxies_with_REMOTE_ADDR(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, 'REMOTE_ADDR');
        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(), 'Assert trusted proxy x-forwarded-for header used with REMOTE_ADDR proxy setting');
        });
    }

    /**
     * Test the most typical usage of TrustProxies:
     * Trusted X-Forwarded-For header.
     */
    public function test_trusted_proxy_sets_trusted_proxies(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, ['192.168.10.10']);
        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(), 'Assert trusted proxy x-forwarded-for header used');
        });
    }

    /**
     * Test X-Forwarded-For header with multiple IP addresses.
     */
    public function test_get_client_ips(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, ['192.168.10.10']);

        $forwardedFor = [
            '192.0.2.2',
            '192.0.2.2, 192.0.2.199',
            '192.0.2.2, 192.0.2.199, 99.99.99.99',
            '192.0.2.2,192.0.2.199',
        ];

        foreach ($forwardedFor as $forwardedForHeader) {
            $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => $forwardedForHeader]);

            $trustedProxy->handle($request, function ($request) use ($forwardedForHeader): void {
                $ips = $request->getClientIps();
                $this->assertSame('192.0.2.2', end($ips), 'Assert sets the '.$forwardedForHeader);
            });
        }
    }

    /**
     * Test X-Forwarded-For header with multiple IP addresses, with some of those being trusted.
     */
    public function test_get_client_ip_with_multiple_ip_addresses_some_of_which_are_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, ['192.168.10.10', '192.0.2.199']);

        $forwardedFor = [
            '192.0.2.2',
            '192.0.2.2, 192.0.2.199',
            '99.99.99.99, 192.0.2.2, 192.0.2.199',
            '192.0.2.2,192.0.2.199',
        ];

        foreach ($forwardedFor as $forwardedForHeader) {
            $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => $forwardedForHeader]);

            $trustedProxy->handle($request, function ($request) use ($forwardedForHeader): void {
                $this->assertSame('192.0.2.2', $request->getClientIp(), 'Assert sets the '.$forwardedForHeader);
            });
        }
    }

    /**
     * Test X-Forwarded-For header with multiple IP addresses, with * wildcard trusting the calling proxy.
     *
     * The left-most entries are supplied by the client and must not be used as the client IP.
     */
    public function test_get_client_ip_with_multiple_ip_addresses_and_wildcard_ignores_spoofed_addresses(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');

        $forwardedFor = [
            '192.0.2.2',
            '192.0.2.199, 192.0.2.2',
            '192.0.2.199,192.0.2.2',
            '99.99.99.99,192.0.2.199,192.0.2.2',
        ];

        foreach ($forwardedFor as $forwardedForHeader) {
            $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => $forwardedForHeader]);

            $trustedProxy->handle($request, function ($request) use ($forwardedForHeader): void {
                $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
                $this->assertSame('192.0.2.2', $request->getClientIp(), 'Assert sets the '.$forwardedForHeader);
            });
        }
    }

    /**
     * Test Forwarded header with multiple IP addresses, with * wildcard trusting the calling proxy.
     */
    public function test_get_client_ip_with_multiple_ip_addresses_and_wildcard_ignores_spoofed_addresses_using_forwarded_header(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_FORWARDED, '*');

        $forwarded = [
            'for=192.0.2.2',
            'for=192.0.2.199,for=192.0.2.2',
            'for=99.99.99.99,for=192.0.2.199,for=192.0.2.2',
        ];

        foreach ($forwarded as $forwardedHeader) {
            $request = $this->createProxiedRequest(['HTTP_FORWARDED' => $forwardedHeader, 'HTTP_X_FORWARDED_FOR' => '']);

            $trustedProxy->handle($request, function ($request) use ($forwardedHeader): void {
                $this->assertSame('192.0.2.2', $request->getClientIp(), 'Assert sets the '.$forwardedHeader);
            });
        }
    }

    /**
     * Test the double wildcard does not trust every address in the forwarded chain.
     */
    public function test_double_wildcard_ignores_spoofed_addresses(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '**');
        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => '1.2.3.4, 192.0.2.2']);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
            $this->assertSame('192.0.2.2', $request->getClientIp());
        });
    }

    /**
     * Regression test for SECO-694: wildcard proxies must not trust every address in the forwarded chain.
     *
     * A client can prepend arbitrary addresses to X-Forwarded-For and the proxy will append to it, so
     * only the address appended by the calling proxy (the right-most entry) may be used as the client IP.
     */
    #[TestWith(['*', '6.6.6.6, 192.0.2.2'])]
    #[TestWith(['*', '6.6.6.6,192.0.2.2'])]
    #[TestWith(['*', '6.6.6.6, 7.7.7.7, 192.0.2.2'])]
    #[TestWith(['*', '127.0.0.1, 192.0.2.2'])]
    #[TestWith(['*', '2001:db8::66, 192.0.2.2'])]
    #[TestWith(['**', '6.6.6.6, 192.0.2.2'])]
    #[TestWith(['**', '6.6.6.6, 7.7.7.7, 192.0.2.2'])]
    #[Ticket('SECO-694')]
    public function test_wildcard_proxies_do_not_trust_spoofed_forwarded_for_addresses($proxies, $forwardedFor): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, $proxies);
        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => $forwardedFor]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
            $this->assertSame('192.0.2.2', $request->getClientIp());
            $this->assertSame('192.0.2.2', $request->ip());
        });
    }

    /**
     * Regression test for SECO-694 using the RFC 7239 Forwarded header.
     */
    #[TestWith(['*'])]
    #[TestWith(['**'])]
    #[Ticket('SECO-694')]
    public function test_wildcard_proxies_do_not_trust_spoofed_forwarded_addresses($proxies): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_FORWARDED, $proxies);
        $request = $this->createProxiedRequest([
            'HTTP_FORWARDED' => 'for=6.6.6.6, for=7.7.7.7, for=192.0.2.2',
            'HTTP_X_FORWARDED_FOR' => '',
        ]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
            $this->assertSame('192.0.2.2', $request->getClientIp());
        });
    }

    /**
     * Regression test for SECO-694 when the calling proxy connects over IPv6.
     */
    #[Ticket('SECO-694')]
    public function test_wildcard_proxies_do_not_trust_spoofed_addresses_from_ipv6_proxy(): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');
        $request = $this->createProxiedRequest([
            'REMOTE_ADDR' => '2001:db8::1',
            'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 2001:db8::2',
        ]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame(['2001:db8::1'], $request->getTrustedProxies());
            $this->assertSame('2001:db8::2', $request->getClientIp());
        });
    }

    /**
     * Regression test for SECO-694: wildcard proxies must never resolve to catch-all address ranges.
     */
    #[TestWith(['*'])]
    #[TestWith(['**'])]
    #[Ticket('SECO-694')]
    public function test_wildcard_proxies_never_trust_catch_all_ranges($proxies): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, $proxies);
        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 192.0.2.2']);

        $trustedProxy->handle($request, function ($request): void {
            foreach (['0.0.0.0/0', '::/0', '0.0.0.0', '::'] as $catchAll) {
                $this->assertNotContains($catchAll, $request->getTrustedProxies());
            }

            $this->assertFalse(IpUtils::checkIp('6.6.6.6', $request->getTrustedProxies()));
            $this->assertFalse(IpUtils::checkIp('192.0.2.2', $request->getTrustedProxies()));
        });
    }

    /**
     * Regression test for SECO-694: platforms that trust the wildcard by default must not trust spoofed addresses.
     */
    #[TestWith(['cloud'])]
    #[TestWith(['forge'])]
    #[TestWith(['vapor'])]
    #[Ticket('SECO-694')]
    public function test_platform_default_proxies_do_not_trust_spoofed_forwarded_for_addresses($platform): void
    {
        $host = match ($platform) {
            'forge' => 'example.on-forge.com',
            'vapor' => 'example.on-vapor.com',
            default => 'example.com',
        };

        if ($platform === 'cloud') {
            $_SERVER['LARAVEL_CLOUD'] = '1';
        } elseif ($platform === 'vapor') {
            $_ENV['VAPOR_SSM_PATH'] = '/vapor/environment';
        }

        $container = Container::getInstance();
        Container::setInstance(new Container)->instance('config', new Repository);

        try {
            $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_FOR' => '6.6.6.6, 192.0.2.2']);
            $request->headers->set('Host', $host);

            if ($platform === 'forge') {
                $request->server->set('FORGE_SERVER_ID', '123');
            }

            (new TrustProxies)->handle($request, function ($request): void {
                $this->assertSame(['192.168.10.10'], $request->getTrustedProxies());
                $this->assertSame('192.0.2.2', $request->ip());
            });
        } finally {
            Container::setInstance($container);
        }
    }

    /**
     * Test distrusting a header.
     */
    public function test_can_distrust_headers(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_FORWARDED, ['192.168.10.10']);

        $request = $this->createProxiedRequest([
            'HTTP_FORWARDED' => 'for=173.174.200.40:443; proto=https; host=serversforhackers.com',
            'HTTP_X_FORWARDED_FOR' => '173.174.200.38',
            'HTTP_X_FORWARDED_HOST' => 'svrs4hkrs.com',
            'HTTP_X_FORWARDED_PORT' => '80',
            'HTTP_X_FORWARDED_PROTO' => 'http',
        ]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.40', $request->getClientIp(),
                'Assert trusted proxy used forwarded header for IP');
            $this->assertSame('https', $request->getScheme(),
                'Assert trusted proxy used forwarded header for scheme');
            $this->assertSame('serversforhackers.com', $request->getHost(),
                'Assert trusted proxy used forwarded header for host');
            $this->assertEquals(443, $request->getPort(), 'Assert trusted proxy used forwarded header for port');
        });
    }

    /**
     * Test that only the X-Forwarded-For header is trusted.
     */
    public function test_x_forwarded_for_header_only_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_X_FORWARDED_FOR, '*');

        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(),
                'Assert trusted proxy used forwarded header for IP');
            $this->assertSame('http', $request->getScheme(),
                'Assert trusted proxy did not use forwarded header for scheme');
            $this->assertSame('localhost', $request->getHost(),
                'Assert trusted proxy did not use forwarded header for host');
            $this->assertEquals(8888, $request->getPort(), 'Assert trusted proxy did not use forwarded header for port');
            $this->assertSame('', $request->getBaseUrl(), 'Assert trusted proxy did not use forwarded header for prefix');
        });
    }

    /**
     * Test that only the X-Forwarded-Host header is trusted.
     */
    public function test_x_forwarded_host_header_only_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_X_FORWARDED_HOST, '*');

        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_HOST' => 'serversforhackers.com:8888']);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('192.168.10.10', $request->getClientIp(),
                'Assert trusted proxy did not use forwarded header for IP');
            $this->assertSame('http', $request->getScheme(),
                'Assert trusted proxy did not use forwarded header for scheme');
            $this->assertSame('serversforhackers.com', $request->getHost(),
                'Assert trusted proxy used forwarded header for host');
            $this->assertEquals(8888, $request->getPort(), 'Assert trusted proxy did not use forwarded header for port');
            $this->assertSame('', $request->getBaseUrl(), 'Assert trusted proxy did not use forwarded header for prefix');
        });
    }

    /**
     * Test that only the X-Forwarded-Port header is trusted.
     */
    public function test_x_forwarded_port_header_only_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_X_FORWARDED_PORT, '*');

        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('192.168.10.10', $request->getClientIp(),
                'Assert trusted proxy did not use forwarded header for IP');
            $this->assertSame('http', $request->getScheme(),
                'Assert trusted proxy did not use forwarded header for scheme');
            $this->assertSame('localhost', $request->getHost(),
                'Assert trusted proxy did not use forwarded header for host');
            $this->assertEquals(443, $request->getPort(), 'Assert trusted proxy used forwarded header for port');
            $this->assertSame('', $request->getBaseUrl(), 'Assert trusted proxy did not use forwarded header for prefix');
        });
    }

    /**
     * Test that only the X-Forwarded-Prefix header is trusted.
     */
    public function test_x_forwarded_prefix_header_only_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_X_FORWARDED_PREFIX, '*');

        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('192.168.10.10', $request->getClientIp(),
                'Assert trusted proxy did not use forwarded header for IP');
            $this->assertSame('http', $request->getScheme(),
                'Assert trusted proxy did not use forwarded header for scheme');
            $this->assertSame('localhost', $request->getHost(),
                'Assert trusted proxy did not use forwarded header for host');
            $this->assertEquals(8888, $request->getPort(), 'Assert trusted proxy did not use forwarded header for port');
            $this->assertSame('/prefix', $request->getBaseUrl(), 'Assert trusted proxy used forwarded header for prefix');
        });
    }

    #[TestWith(['/prefix', '/prefix'])]
    #[TestWith(['/prefix/', '/prefix'])]
    #[TestWith(['/api/v1.0', '/api/v1.0'])]
    #[TestWith(['/caf%C3%A9', '/caf%C3%A9'])]
    #[TestWith(['/', ''])]
    #[TestWith(['/first, /second', '/first'])]
    #[TestWith(['prefix', '/prefix'])]
    #[TestWith(['@evil.example', '/@evil.example'])]
    #[TestWith(['.evil.example', '/.evil.example'])]
    #[TestWith(['first, second', '/first'])]
    public function test_valid_x_forwarded_prefix_is_used($prefix, $expected): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');

        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_PREFIX' => $prefix]);

        $trustedProxy->handle($request, function ($request) use ($expected): void {
            $this->assertSame($expected, $request->getBaseUrl());
            $this->assertSame('https://serversforhackers.com'.$expected, $request->root());
        });
    }

    #[TestWith(['//evil.example'])]
    #[TestWith(['/prefix//evil'])]
    #[TestWith(['/\\evil.example'])]
    #[TestWith(['/prefix?evil'])]
    #[TestWith(['/prefix#evil'])]
    #[TestWith(['/pre fix'])]
    #[TestWith(["/prefix\nevil"])]
    #[TestWith(['\\Q![x](http://evil.example'])]
    #[TestWith(['/![x](http://evil.example'])]
    #[TestWith(['/prefix, /![x](http://evil.example'])]
    public function test_invalid_x_forwarded_prefix_is_ignored($prefix): void
    {
        $trustedProxy = $this->createTrustedProxy($this->headerAll, '*');

        $request = $this->createProxiedRequest(['HTTP_X_FORWARDED_PREFIX' => $prefix]);

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('', $request->getBaseUrl());
            $this->assertSame('https://serversforhackers.com', $request->root());
            $this->assertFalse($request->headers->has('X-Forwarded-Prefix'));
        });
    }

    /**
     * Test that only the X-Forwarded-Proto header is trusted.
     */
    public function test_x_forwarded_proto_header_only_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(Request::HEADER_X_FORWARDED_PROTO, '*');

        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('192.168.10.10', $request->getClientIp(),
                'Assert trusted proxy did not use forwarded header for IP');
            $this->assertSame('https', $request->getScheme(),
                'Assert trusted proxy used forwarded header for scheme');
            $this->assertSame('localhost', $request->getHost(),
                'Assert trusted proxy did not use forwarded header for host');
            $this->assertEquals(8888, $request->getPort(), 'Assert trusted proxy did not use forwarded header for port');
            $this->assertSame('', $request->getBaseUrl(), 'Assert trusted proxy did not use forwarded header for prefix');
        });
    }

    /**
     * Test a combination of individual X-Forwarded-* headers are trusted.
     */
    public function test_x_forwarded_multiple_individual_headers_trusted(): void
    {
        $trustedProxy = $this->createTrustedProxy(
            Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
            '*'
        );

        $request = $this->createProxiedRequest();

        $trustedProxy->handle($request, function ($request): void {
            $this->assertSame('173.174.200.38', $request->getClientIp(),
                'Assert trusted proxy used forwarded header for IP');
            $this->assertSame('https', $request->getScheme(),
                'Assert trusted proxy used forwarded header for scheme');
            $this->assertSame('serversforhackers.com', $request->getHost(),
                'Assert trusted proxy used forwarded header for host');
            $this->assertEquals(443, $request->getPort(), 'Assert trusted proxy used forwarded header for port');
            $this->assertSame('', $request->getBaseUrl(), 'Assert trusted proxy did not use forwarded header for prefix');
        });
    }

    /**
     * Test to ensure it's reading text-based configurations and converting it correctly.
     */
    public function test_is_reading_text_based_configurations(): void
    {
        $request = $this->createProxiedRequest();

        // trust *all* "X-Forwarded-*" headers
        $trustedProxy = $this->createTrustedProxy('HEADER_X_FORWARDED_ALL', '192.168.1.1, 192.168.1.2');
        $trustedProxy->handle($request, function (Request $request): void {
            $this->assertEquals($request->getTrustedHeaderSet(), $this->headerAll,
                'Assert trusted proxy used all "X-Forwarded-*" header');

            $this->assertEquals(['192.168.1.1', '192.168.1.2'], $request->getTrustedProxies(),
                'Assert trusted proxy using proxies as string separated by comma.');
        });

        // or, if your proxy instead uses the "Forwarded" header
        $trustedProxy = $this->createTrustedProxy('HEADER_FORWARDED', '192.168.1.1, 192.168.1.2');
        $trustedProxy->handle($request, function (Request $request): void {
            $this->assertEquals(Request::HEADER_FORWARDED, $request->getTrustedHeaderSet(),
                'Assert trusted proxy used forwarded header');

            $this->assertEquals(['192.168.1.1', '192.168.1.2'], $request->getTrustedProxies(),
                'Assert trusted proxy using proxies as string separated by comma.');
        });

        // or, if you're using AWS ELB
        $trustedProxy = $this->createTrustedProxy('HEADER_X_FORWARDED_AWS_ELB', '192.168.1.1, 192.168.1.2');
        $trustedProxy->handle($request, function (Request $request): void {
            $this->assertEquals(Request::HEADER_X_FORWARDED_AWS_ELB, $request->getTrustedHeaderSet(),
                'Assert trusted proxy used AWS ELB header');

            $this->assertEquals(['192.168.1.1', '192.168.1.2'], $request->getTrustedProxies(),
                'Assert trusted proxy using proxies as string separated by comma.');
        });
    }

    /**
     * Fake an HTTP request by generating a Symfony Request object.
     *
     * @param  array  $serverOverrides
     * @return \Illuminate\Http\Request
     */
    protected function createProxiedRequest($serverOverrides = [])
    {
        // Add some X-Forwarded headers and over-ride
        // defaults, simulating a request made over a proxy
        $serverOverrides = array_replace([
            'HTTP_X_FORWARDED_FOR' => '173.174.200.38',         // X-Forwarded-For    -- getClientIp()
            'HTTP_X_FORWARDED_HOST' => 'serversforhackers.com', // X-Forwarded-Host   -- getHosts()
            'HTTP_X_FORWARDED_PORT' => '443',                   // X-Forwarded-Port   -- getPort()
            'HTTP_X_FORWARDED_PREFIX' => '/prefix',             // X-Forwarded-Prefix -- getBaseUrl()
            'HTTP_X_FORWARDED_PROTO' => 'https',                // X-Forwarded-Proto  -- getScheme() / isSecure()
            'SERVER_PORT' => 8888,
            'HTTP_HOST' => 'localhost',
            'REMOTE_ADDR' => '192.168.10.10',
        ], $serverOverrides);

        // Create a fake request made over "http", one that we'd get over a proxy
        // which is likely something like this:
        $request = Request::create('http://localhost:8888/tag/proxy', 'GET', [], [], [], $serverOverrides, null);
        // Need to make sure these haven't already been set
        $request::setTrustedProxies([], $this->headerAll);

        return $request;
    }

    /**
     * Create an anonymous middleware class.
     *
     * @param  null|string|int  $trustedHeaders
     * @param  null|array|string  $trustedProxies
     * @return \Illuminate\Http\Middleware\TrustProxies
     */
    protected function createTrustedProxy($trustedHeaders, $trustedProxies)
    {
        return new class($trustedHeaders, $trustedProxies) extends TrustProxies
        {
            public function __construct($trustedHeaders, $trustedProxies)
            {
                $this->headers = $trustedHeaders;
                $this->proxies = $trustedProxies;
            }
        };
    }
}
