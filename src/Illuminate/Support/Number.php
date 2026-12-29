<?php

namespace Illuminate\Support;

use Illuminate\Support\Traits\Macroable;
use NumberFormatter;
use RuntimeException;

use function array_key_exists;
use function count;
use function extension_loaded;
use function is_null;
use function sprintf;

class Number
{
    use Macroable;

    /**
     * The cached number formatters.
     *
     * @var array<string, \NumberFormatter>
     */
    protected static $formatters = [];

    /**
     * The cached currency formatters.
     *
     * @var array<string, \NumberFormatter|false>
     */
    protected static $currencyFormatters = [];

    /**
     * The current default locale.
     *
     * @var string
     */
    protected static $locale = 'en';

    /**
     * The current default currency.
     *
     * @var string
     */
    protected static $currency = 'USD';

    /**
     * Format the given number according to the current locale.
     *
     * @return string|false
     */
    public static function format(int|float $number, ?int $precision = null, ?int $maxPrecision = null, ?string $locale = null)
    {
        static::ensureIntlExtensionIsInstalled();

        $formatter = static::formatter(
            $locale ?? static::$locale,
            NumberFormatter::DECIMAL,
            is_null($maxPrecision) ? $precision : null,
            $maxPrecision
        );

        return $formatter->format(static::withoutNegativeZero($number, $formatter->format(...)));
    }

    /**
     * Parse the given string according to the specified format type.
     *
     * @param  NumberFormatter::TYPE_DEFAULT|NumberFormatter::TYPE_INT32|NumberFormatter::TYPE_INT64|NumberFormatter::TYPE_DOUBLE|null  $type
     */
    public static function parse(string $string, ?int $type = NumberFormatter::TYPE_DOUBLE, ?string $locale = null): int|float|false
    {
        static::ensureIntlExtensionIsInstalled();

        $formatter = static::formatter($locale ?? static::$locale, NumberFormatter::DECIMAL);

        return $formatter->parse($string, $type);
    }

    /**
     * Parse a string into an integer according to the specified locale.
     */
    public static function parseInt(string $string, ?string $locale = null): int|false
    {
        return self::parse($string, NumberFormatter::TYPE_INT64, $locale);
    }

    /**
     * Parse a string into a float according to the specified locale.
     */
    public static function parseFloat(string $string, ?string $locale = null): float|false
    {
        return self::parse($string, NumberFormatter::TYPE_DOUBLE, $locale);
    }

    /**
     * Spell out the given number in the given locale.
     *
     * @return string|false
     */
    public static function spell(int|float $number, ?string $locale = null, ?int $after = null, ?int $until = null)
    {
        static::ensureIntlExtensionIsInstalled();

        if (! is_null($after) && $number <= $after) {
            return static::format($number, locale: $locale);
        }

        if (! is_null($until) && $number >= $until) {
            return static::format($number, locale: $locale);
        }

        $formatter = static::formatter($locale ?? static::$locale, NumberFormatter::SPELLOUT);

        return $formatter->format($number);
    }

    /**
     * Convert the given number to ordinal form.
     *
     * @return string|false
     */
    public static function ordinal(int|float $number, ?string $locale = null)
    {
        static::ensureIntlExtensionIsInstalled();

        $formatter = static::formatter($locale ?? static::$locale, NumberFormatter::ORDINAL);

        return $formatter->format($number);
    }

    /**
     * Spell out the given number in the given locale in ordinal form.
     *
     * @return string|false
     */
    public static function spellOrdinal(int|float $number, ?string $locale = null)
    {
        static::ensureIntlExtensionIsInstalled();

        $formatter = static::formatter(
            $locale ?? static::$locale,
            NumberFormatter::SPELLOUT,
            ordinal: true
        );

        return $formatter->format($number);
    }

    /**
     * Convert the given number to its percentage equivalent.
     *
     * @return string|false
     */
    public static function percentage(int|float $number, int $precision = 0, ?int $maxPrecision = null, ?string $locale = null)
    {
        static::ensureIntlExtensionIsInstalled();

        $formatter = static::formatter(
            $locale ?? static::$locale,
            NumberFormatter::PERCENT,
            is_null($maxPrecision) ? $precision : null,
            $maxPrecision
        );

        return $formatter->format(static::withoutNegativeZero($number / 100, $formatter->format(...)));
    }

    /**
     * Convert the given number to its currency equivalent.
     *
     * @return string|false
     */
    public static function currency(int|float $number, string $in = '', ?string $locale = null, ?int $precision = null)
    {
        static::ensureIntlExtensionIsInstalled();

        $locale ??= static::$locale;
        $currency = ! empty($in) ? $in : static::$currency;
        $key = $locale.'|'.($precision ?? '-').'|'.$currency;

        if (! array_key_exists($key, static::$currencyFormatters)) {
            $formatter = static::newFormatter($locale, NumberFormatter::CURRENCY, $precision);

            static::$currencyFormatters[$key] = $formatter->setTextAttribute(
                NumberFormatter::CURRENCY_CODE, $currency
            ) ? $formatter : false;
        }

        $formatter = static::$currencyFormatters[$key];

        if ($formatter === false) {
            $formatter = static::newFormatter($locale, NumberFormatter::CURRENCY, $precision);

            return $formatter->formatCurrency(
                static::withoutNegativeZero($number, fn ($number) => $formatter->formatCurrency($number, $currency)),
                $currency,
            );
        }

        return $formatter->format(static::withoutNegativeZero($number, $formatter->format(...)));
    }

    /**
     * Convert the given number to its file size equivalent.
     *
     * @return string
     */
    public static function fileSize(int|float $bytes, int $precision = 0, ?int $maxPrecision = null)
    {
        if (! is_finite($bytes)) {
            return sprintf('%s B', static::format($bytes, $precision, $maxPrecision));
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];

        $unitCount = count($units);

        for ($i = 0; (abs($bytes) / 1024) > 0.9 && ($i < $unitCount - 1); $i++) {
            $bytes /= 1024;
        }

        return sprintf('%s %s', static::format($bytes, $precision, $maxPrecision), $units[$i]);
    }

    /**
     * Convert the number to its human-readable equivalent.
     *
     * @return string|false
     */
    public static function abbreviate(int|float $number, int $precision = 0, ?int $maxPrecision = null)
    {
        return static::forHumans($number, $precision, $maxPrecision, abbreviate: true);
    }

    /**
     * Convert the number to its human-readable equivalent.
     *
     * @return string|false
     */
    public static function forHumans(int|float $number, int $precision = 0, ?int $maxPrecision = null, bool $abbreviate = false)
    {
        return static::summarize($number, $precision, $maxPrecision, $abbreviate ? [
            3 => 'K',
            6 => 'M',
            9 => 'B',
            12 => 'T',
            15 => 'Q',
        ] : [
            3 => ' thousand',
            6 => ' million',
            9 => ' billion',
            12 => ' trillion',
            15 => ' quadrillion',
        ]);
    }

    /**
     * Convert the number to its human-readable equivalent.
     *
     * @param  array<int, string>  $units
     * @return string|false
     *
     * @phpstan-return ($number is INF ? '∞' : ($number is NAN ? 'NaN' : ($number is 0 ? ($precision is non-positive-int ? '0' : non-empty-string|false) : non-empty-string|false)))
     */
    protected static function summarize(int|float $number, int $precision = 0, ?int $maxPrecision = null, array $units = [])
    {
        if (! is_finite($number)) {
            return static::format($number, $precision, $maxPrecision);
        }

        if ($units === []) {
            $units = [
                3 => 'K',
                6 => 'M',
                9 => 'B',
                12 => 'T',
                15 => 'Q',
            ];
        }

        switch (true) {
            case (float) $number === 0.0:
                return $precision > 0 ? static::format(0, $precision, $maxPrecision) : '0';
            case $number < 0:
                $summary = static::summarize(abs($number), $precision, $maxPrecision, $units);

                // Avoid a spurious "-0" when the magnitude rounds down to zero at the given precision...
                return $summary === static::summarize(0, $precision, $maxPrecision, $units)
                    ? $summary
                    : sprintf('-%s', $summary);
            case $number >= 1e15:
                return sprintf('%s'.end($units), static::summarize($number / 1e15, $precision, $maxPrecision, $units));
        }

        $numberExponent = floor(log10($number));
        $displayExponent = max(0, $numberExponent - ($numberExponent % 3));
        $number /= 10 ** $displayExponent;

        $formatted = static::format($number, $precision, $maxPrecision);

        if (static::parseFloat($formatted) >= 1000 && isset($units[$displayExponent + 3])) {
            $number /= 1000;
            $displayExponent += 3;
            $formatted = static::format($number, $precision, $maxPrecision);
        }

        return trim(sprintf('%s%s', $formatted, $units[$displayExponent] ?? ''));
    }

    /**
     * Clamp the given number between the given minimum and maximum.
     *
     * @return int|float
     */
    public static function clamp(int|float $number, int|float $min, int|float $max)
    {
        return min(max($number, $min), $max);
    }

    /**
     * Split the given number into pairs of min/max values.
     *
     * @return list<array{int|float, int|float}>
     */
    public static function pairs(int|float $to, int|float $by, int|float $start = 0, int|float $offset = 1)
    {
        if ($by == 0) {
            throw new \InvalidArgumentException('The $by argument must not be zero.');
        }

        $by = abs($by);

        $output = [];

        for ($lower = $start; $lower < $to; $lower += $by) {
            $upper = $lower + $by - $offset;

            if ($upper > $to) {
                $upper = $to;
            }

            $output[] = [$lower, $upper];
        }

        if ($output !== [] && $lower == $to && end($output)[1] < $to) {
            $output[] = [$lower, $to];
        }

        return $output;
    }

    /**
     * Remove any trailing zero digits after the decimal point of the given number.
     *
     * @return int|float
     */
    public static function trim(int|float $number)
    {
        if (is_infinite($number) || is_nan($number)) {
            return $number;
        }

        return json_decode(json_encode($number));
    }

    /**
     * Execute the given callback using the given locale.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withLocale(string $locale, callable $callback)
    {
        $previousLocale = static::$locale;

        static::useLocale($locale);

        try {
            return $callback();
        } finally {
            static::useLocale($previousLocale);
        }
    }

    /**
     * Execute the given callback using the given currency.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withCurrency(string $currency, callable $callback)
    {
        $previousCurrency = static::$currency;

        static::useCurrency($currency);

        try {
            return $callback();
        } finally {
            static::useCurrency($previousCurrency);
        }
    }

    /**
     * Set the default locale.
     *
     * @return void
     */
    public static function useLocale(string $locale)
    {
        static::$locale = $locale;
    }

    /**
     * Set the default currency.
     *
     * @return void
     */
    public static function useCurrency(string $currency)
    {
        static::$currency = $currency;
    }

    /**
     * Get the default locale.
     *
     * @return string
     */
    public static function defaultLocale()
    {
        return static::$locale;
    }

    /**
     * Get the default currency.
     *
     * @return string
     */
    public static function defaultCurrency()
    {
        return static::$currency;
    }

    /**
     * Get a cached number formatter for the given configuration.
     */
    protected static function formatter(
        string $locale,
        int $style,
        ?int $precision = null,
        ?int $maxPrecision = null,
        bool $ordinal = false
    ): NumberFormatter {
        $key = $locale.'|'.$style.'|'.($precision ?? '-').'|'.($maxPrecision ?? '-').'|'.(int) $ordinal;

        return static::$formatters[$key] ??= static::newFormatter(
            $locale, $style, $precision, $maxPrecision, $ordinal
        );
    }

    /**
     * Create a new number formatter for the given configuration.
     */
    protected static function newFormatter(
        string $locale,
        int $style,
        ?int $precision = null,
        ?int $maxPrecision = null,
        bool $ordinal = false
    ): NumberFormatter {
        $formatter = new NumberFormatter($locale, $style);

        if (! is_null($maxPrecision)) {
            $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $maxPrecision);
        } elseif (! is_null($precision)) {
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $precision);
        }

        if ($ordinal) {
            $formatter->setTextAttribute(NumberFormatter::DEFAULT_RULESET, '%spellout-ordinal');
        }

        return $formatter;
    }

    /**
     * Ensure the "intl" PHP extension is installed.
     *
     * @return void
     *
     * @throws \RuntimeException
     */
    protected static function ensureIntlExtensionIsInstalled()
    {
        if (! extension_loaded('intl')) {
            $method = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'];

            throw new RuntimeException('The "intl" PHP extension is required to use the ['.$method.'] method.');
        }
    }

    /**
     * Replace a negative number that would be formatted as zero with zero, avoiding a "-0" result.
     *
     * @param  callable(int|float): (string|false)  $format
     * @return int|float
     */
    protected static function withoutNegativeZero(int|float $number, callable $format)
    {
        if ($number == 0) {
            return 0;
        }

        return $number < 0 && $format(abs($number)) === $format(0) ? 0 : $number;
    }
}
