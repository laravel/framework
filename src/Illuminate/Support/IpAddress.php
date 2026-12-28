<?php

namespace Illuminate\Support;

class IpAddress
{
    /**
     * The prefix length that IPv6 addresses are reduced to.
     *
     * @var int
     */
    protected static $ipv6PrefixLength = 64;

    /**
     * Get the network that requests from the given IP address should be attributed to.
     *
     * @param  string  $address
     * @param  int|null  $ipv6PrefixLength
     * @return string
     */
    public static function network(string $address, ?int $ipv6PrefixLength = null)
    {
        $packed = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? @inet_pton($address) : false;

        if ($packed === false) {
            return $address;
        }

        if (str_starts_with($packed, "\0\0\0\0\0\0\0\0\0\0\xff\xff")) {
            return inet_ntop(substr($packed, 12));
        }

        $length = $ipv6PrefixLength ?? static::$ipv6PrefixLength;

        if ($length >= 128) {
            return inet_ntop($packed);
        }

        $mask = str_repeat("\xff", intdiv($length, 8));

        if ($length % 8 > 0) {
            $mask .= chr(0xFF << (8 - $length % 8) & 0xFF);
        }

        return inet_ntop($packed & str_pad($mask, 16, "\0")).'/'.$length;
    }

    /**
     * Set the prefix length that IPv6 addresses are reduced to.
     *
     * @param  int  $length
     * @return void
     */
    public static function useIpv6PrefixLength(int $length)
    {
        static::$ipv6PrefixLength = $length;
    }
}
