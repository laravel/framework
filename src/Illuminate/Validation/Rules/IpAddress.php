<?php

namespace Illuminate\Validation\Rules;

use InvalidArgumentException;
use Stringable;

use function in_array;
use function sprintf;

class IpAddress implements Stringable
{
    /**
     * @var 4|6|null
     */
    protected ?int $version = null;
    private array $allowedVersions = [4, 6];

    /**
     * Set the IP version.
     *
     * @template TVersion of int
     *
     * @param  TVersion  $version
     *
     * @phpstan-return  ($version is 4|6 ? static : never)
     *
     * @throws InvalidArgumentException
     */
    public function version(int $version): static
    {
        if (! in_array($version, $this->allowedVersions)) {
            throw new InvalidArgumentException(sprintf(
                'The provided IP version %d is invalid. Please use one of these: %s',
                $version,
                implode(', ', $this->allowedVersions),
            ));
        }

        $this->version = $version;

        return $this;
    }

    /**
     * Convert the rule to a validation string.
     *
     * @return 'ip'|'ipv4'|'ipv6'
     */
    public function __toString(): string
    {
        return $this->version === null ? 'ip' : "ipv{$this->version}";
    }
}
