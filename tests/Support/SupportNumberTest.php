<?php

namespace Illuminate\Tests\Support;

use Illuminate\Support\Number;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

final class SupportNumberTest extends TestCase
{
    public function testDefaultLocale(): void
    {
        $this->assertSame('en', Number::defaultLocale());
    }

    public function testDefaultCurrency(): void
    {
        $this->assertSame('USD', Number::defaultCurrency());
    }

    #[RequiresPhpExtension('intl')]
    public function testFormat(): void
    {
        $this->assertSame('0', Number::format(0));
        $this->assertSame('0', Number::format(0.0));
        $this->assertSame('0', Number::format(0.00));
        $this->assertSame('1', Number::format(1));
        $this->assertSame('10', Number::format(10));
        $this->assertSame('25', Number::format(25));
        $this->assertSame('100', Number::format(100));
        $this->assertSame('100,000', Number::format(100000));
        $this->assertSame('100,000.00', Number::format(100000, precision: 2));
        $this->assertSame('100,000.12', Number::format(100000.123, precision: 2));
        $this->assertSame('100,000.123', Number::format(100000.1234, maxPrecision: 3));
        $this->assertSame('100,000.124', Number::format(100000.1236, maxPrecision: 3));
        $this->assertSame('123,456,789', Number::format(123456789));

        $this->assertSame('-1', Number::format(-1));
        $this->assertSame('-10', Number::format(-10));
        $this->assertSame('-25', Number::format(-25));

        $this->assertSame('0.2', Number::format(0.2));
        $this->assertSame('0.20', Number::format(0.2, precision: 2));
        $this->assertSame('0.123', Number::format(0.1234, maxPrecision: 3));
        $this->assertSame('1.23', Number::format(1.23));
        $this->assertSame('-1.23', Number::format(-1.23));
        $this->assertSame('123.456', Number::format(123.456));

        $this->assertSame('∞', Number::format(INF));
        $this->assertSame('NaN', Number::format(NAN));

        $this->assertSame('0', Number::format(-0.0));
        $this->assertSame('0', Number::format(-0.4, precision: 0));
        $this->assertSame('0.0', Number::format(-0.04, precision: 1));
        $this->assertSame('-0.1', Number::format(-0.06, precision: 1));
    }

    #[RequiresPhpExtension('intl')]
    public function testFormattersAreReusedWithoutLeakingConfiguration(): void
    {
        $this->assertSame('$1,234.57', Number::currency(1234.567, 'USD', precision: 2));
        $this->assertSame('¥1,235', Number::currency(1234.567, 'JPY'));
        $this->assertSame('$1,234.57', Number::currency(1234.567, 'USD', precision: 2));
        $this->assertSame('1,234.57', Number::format(1234.567, precision: 2));
        $this->assertSame('1,234.567', Number::format(1234.567));
        $this->assertSame('1,234.57', Number::format(1234.567, precision: 2));
        $this->assertSame('12.3%', Number::percentage(12.345, precision: 1));
        $this->assertSame('12%', Number::percentage(12.345));
        $this->assertSame('12.3%', Number::percentage(12.345, precision: 1));
        $this->assertSame('123.456.789', Number::format(123456789, locale: 'de'));
        $this->assertSame('123,456,789', Number::format(123456789, locale: 'en'));
        $this->assertSame('123.456.789', Number::format(123456789, locale: 'de'));
        $this->assertSame('10,000', Number::spell(10000, until: 10000));
        $this->assertSame('ten thousand', Number::spell(10000));
        $this->assertSame('first', Number::spellOrdinal(1));
        $this->assertSame('1st', Number::ordinal(1));
        $this->assertSame('one', Number::spell(1));
    }

    #[RequiresPhpExtension('intl')]
    public function testFormatWithDifferentLocale(): void
    {
        $this->assertSame('123,456,789', Number::format(123456789, locale: 'en'));
        $this->assertSame('123.456.789', Number::format(123456789, locale: 'de'));
        $this->assertSame('123 456 789', Number::format(123456789, locale: 'fr'));
        $this->assertSame('123 456 789', Number::format(123456789, locale: 'ru'));
        $this->assertSame('123 456 789', Number::format(123456789, locale: 'sv'));
    }

    #[RequiresPhpExtension('intl')]
    public function testFormatWithAppLocale(): void
    {
        $this->assertSame('123,456,789', Number::format(123456789));

        Number::useLocale('de');

        $this->assertSame('123.456.789', Number::format(123456789));

        Number::useLocale('en');
    }

    public function testSpellout(): void
    {
        $this->assertSame('ten', Number::spell(10));
        $this->assertSame('one point two', Number::spell(1.2));
    }

    #[RequiresPhpExtension('intl')]
    public function testSpelloutWithLocale(): void
    {
        $this->assertSame('trois', Number::spell(3, 'fr'));
    }

    #[RequiresPhpExtension('intl')]
    public function testSpelloutWithThreshold(): void
    {
        $this->assertSame('9', Number::spell(9, after: 10));
        $this->assertSame('10', Number::spell(10, after: 10));
        $this->assertSame('eleven', Number::spell(11, after: 10));

        $this->assertSame('nine', Number::spell(9, until: 10));
        $this->assertSame('10', Number::spell(10, until: 10));
        $this->assertSame('11', Number::spell(11, until: 10));

        $this->assertSame('ten thousand', Number::spell(10000, until: 50000));
        $this->assertSame('100,000', Number::spell(100000, until: 50000));
    }

    public function testOrdinal(): void
    {
        $this->assertSame('1st', Number::ordinal(1));
        $this->assertSame('2nd', Number::ordinal(2));
        $this->assertSame('3rd', Number::ordinal(3));
    }

    #[RequiresPhpExtension('intl')]
    public function testSpellOrdinal(): void
    {
        $this->assertSame('first', Number::spellOrdinal(1));
        $this->assertSame('second', Number::spellOrdinal(2));
        $this->assertSame('third', Number::spellOrdinal(3));
    }

    #[RequiresPhpExtension('intl')]
    public function testToPercent(): void
    {
        $this->assertSame('0%', Number::percentage(0, precision: 0));
        $this->assertSame('0%', Number::percentage(0));
        $this->assertSame('1%', Number::percentage(1));
        $this->assertSame('10.00%', Number::percentage(10, precision: 2));
        $this->assertSame('100%', Number::percentage(100));
        $this->assertSame('100.00%', Number::percentage(100, precision: 2));
        $this->assertSame('100.123%', Number::percentage(100.1234, maxPrecision: 3));

        $this->assertSame('300%', Number::percentage(300));
        $this->assertSame('1,000%', Number::percentage(1000));

        $this->assertSame('2%', Number::percentage(1.75));
        $this->assertSame('1.75%', Number::percentage(1.75, precision: 2));
        $this->assertSame('1.750%', Number::percentage(1.75, precision: 3));
        $this->assertSame('0%', Number::percentage(0.12345));
        $this->assertSame('0.00%', Number::percentage(0, precision: 2));
        $this->assertSame('0.12%', Number::percentage(0.12345, precision: 2));
        $this->assertSame('0.1235%', Number::percentage(0.12345, precision: 4));

        $this->assertSame('0%', Number::percentage(-0.4));
        $this->assertSame('0.0%', Number::percentage(-0.04, precision: 1));
        $this->assertSame('-0.4%', Number::percentage(-0.4, precision: 1));
        $this->assertSame('-5%', Number::percentage(-5));
    }

    #[RequiresPhpExtension('intl')]
    public function testToCurrency(): void
    {
        $this->assertSame('$0.00', Number::currency(0));
        $this->assertSame('$1.00', Number::currency(1));
        $this->assertSame('$10.00', Number::currency(10));

        $this->assertSame('€0.00', Number::currency(0, 'EUR'));
        $this->assertSame('€1.00', Number::currency(1, 'EUR'));
        $this->assertSame('€10.00', Number::currency(10, 'EUR'));

        $this->assertSame('-$5.00', Number::currency(-5));
        $this->assertSame('$5.00', Number::currency(5.00));
        $this->assertSame('$5.32', Number::currency(5.325));

        $this->assertSame('$0', Number::currency(0, precision: 0));
        $this->assertSame('$5', Number::currency(5.00, precision: 0));
        $this->assertSame('$10', Number::currency(10.252, precision: 0));

        $this->assertSame('$0.00', Number::currency(-0.001));
        $this->assertSame('$0.00', Number::currency(0.1 + 0.2 - 0.3 - 0.0000000001));
        $this->assertSame('$0', Number::currency(-0.4, precision: 0));
        $this->assertSame('-$0.01', Number::currency(-0.006));
    }

    #[RequiresPhpExtension('intl')]
    public function testToCurrencyWithDifferentLocale(): void
    {
        $this->assertSame('1,00 €', Number::currency(1, 'EUR', 'de'));
        $this->assertSame('1,00 $', Number::currency(1, 'USD', 'de'));
        $this->assertSame('1,00 £', Number::currency(1, 'GBP', 'de'));

        $this->assertSame('123.456.789,12 $', Number::currency(123456789.12345, 'USD', 'de'));
        $this->assertSame('123.456.789,12 €', Number::currency(123456789.12345, 'EUR', 'de'));
        $this->assertSame('1 234,56 $US', Number::currency(1234.56, 'USD', 'fr'));
    }

    public function testBytesToHuman(): void
    {
        $this->assertSame('0 B', Number::fileSize(0));
        $this->assertSame('0.00 B', Number::fileSize(0, precision: 2));
        $this->assertSame('1 B', Number::fileSize(1));
        $this->assertSame('1 KB', Number::fileSize(1024));
        $this->assertSame('2 KB', Number::fileSize(2048));
        $this->assertSame('2.00 KB', Number::fileSize(2048, precision: 2));
        $this->assertSame('1.23 KB', Number::fileSize(1264, precision: 2));
        $this->assertSame('1.234 KB', Number::fileSize(1264.12345, maxPrecision: 3));
        $this->assertSame('1.234 KB', Number::fileSize(1264, 3));
        $this->assertSame('5 GB', Number::fileSize(1024 * 1024 * 1024 * 5));
        $this->assertSame('10 TB', Number::fileSize((1024 ** 4) * 10));
        $this->assertSame('10 PB', Number::fileSize((1024 ** 5) * 10));
        $this->assertSame('1 ZB', Number::fileSize(1024 ** 7));
        $this->assertSame('1 YB', Number::fileSize(1024 ** 8));
        $this->assertSame('1,024 YB', Number::fileSize(1024 ** 9));

        $this->assertSame('-1 B', Number::fileSize(-1));
        $this->assertSame('-2 KB', Number::fileSize(-2048));
        $this->assertSame('-2.00 KB', Number::fileSize(-2048, precision: 2));
        $this->assertSame('-1.23 KB', Number::fileSize(-1264, precision: 2));
        $this->assertSame('-5 GB', Number::fileSize(-1024 * 1024 * 1024 * 5));

        $this->assertSame('∞ B', Number::fileSize(INF));
        $this->assertSame('-∞ B', Number::fileSize(-INF));
        $this->assertSame('NaN B', Number::fileSize(NAN));
    }

    public function testBytesToHumanWithIecUnits(): void
    {
        $this->assertSame('0 B', Number::fileSize(0, iec: true));
        $this->assertSame('1 B', Number::fileSize(1, iec: true));
        $this->assertSame('1 KiB', Number::fileSize(1024, iec: true));
        $this->assertSame('2.00 KiB', Number::fileSize(2048, precision: 2, iec: true));
        $this->assertSame('1.234 KiB', Number::fileSize(1264.12345, maxPrecision: 3, iec: true));
        $this->assertSame('1.5 MiB', Number::fileSize(1024 * 1024 * 1.5, 1, null, true));
        $this->assertSame('5 GiB', Number::fileSize(1024 * 1024 * 1024 * 5, iec: true));
        $this->assertSame('10 TiB', Number::fileSize((1024 ** 4) * 10, iec: true));
        $this->assertSame('10 PiB', Number::fileSize((1024 ** 5) * 10, iec: true));
        $this->assertSame('1 EiB', Number::fileSize(1024 ** 6, iec: true));
        $this->assertSame('1 ZiB', Number::fileSize(1024 ** 7, iec: true));
        $this->assertSame('1 YiB', Number::fileSize(1024 ** 8, iec: true));
        $this->assertSame('1,024 YiB', Number::fileSize(1024 ** 9, iec: true));

        $this->assertSame('-2 KiB', Number::fileSize(-2048, iec: true));
        $this->assertSame('-5 GiB', Number::fileSize(-1024 * 1024 * 1024 * 5, iec: true));

        $this->assertSame('∞ B', Number::fileSize(INF, iec: true));
        $this->assertSame('NaN B', Number::fileSize(NAN, iec: true));
    }

    public function testClamp(): void
    {
        $this->assertSame(2, Number::clamp(1, 2, 3));
        $this->assertSame(3, Number::clamp(5, 2, 3));
        $this->assertSame(5, Number::clamp(5, 1, 10));
        $this->assertSame(4.5, Number::clamp(4.5, 1, 10));
        $this->assertSame(1, Number::clamp(-10, 1, 5));
    }

    public function testToHuman(): void
    {
        $this->assertSame('1', Number::forHumans(1));
        $this->assertSame('1.00', Number::forHumans(1, precision: 2));
        $this->assertSame('10', Number::forHumans(10));
        $this->assertSame('100', Number::forHumans(100));
        $this->assertSame('1 thousand', Number::forHumans(1000));
        $this->assertSame('1.00 thousand', Number::forHumans(1000, precision: 2));
        $this->assertSame('1 thousand', Number::forHumans(1000, maxPrecision: 2));
        $this->assertSame('1 thousand', Number::forHumans(1230));
        $this->assertSame('1.2 thousand', Number::forHumans(1230, maxPrecision: 1));
        $this->assertSame('1 million', Number::forHumans(1000000));
        $this->assertSame('1 billion', Number::forHumans(1000000000));
        $this->assertSame('1 trillion', Number::forHumans(1000000000000));
        $this->assertSame('1 quadrillion', Number::forHumans(1000000000000000));
        $this->assertSame('1 thousand quadrillion', Number::forHumans(1000000000000000000));

        $this->assertSame('123', Number::forHumans(123));
        $this->assertSame('1 thousand', Number::forHumans(1234));
        $this->assertSame('1.23 thousand', Number::forHumans(1234, precision: 2));
        $this->assertSame('12 thousand', Number::forHumans(12345));
        $this->assertSame('1 million', Number::forHumans(1234567));
        $this->assertSame('1 billion', Number::forHumans(1234567890));
        $this->assertSame('1 trillion', Number::forHumans(1234567890123));
        $this->assertSame('1.23 trillion', Number::forHumans(1234567890123, precision: 2));
        $this->assertSame('1 quadrillion', Number::forHumans(1234567890123456));
        $this->assertSame('1.23 thousand quadrillion', Number::forHumans(1234567890123456789, precision: 2));
        $this->assertSame('490 thousand', Number::forHumans(489939));
        $this->assertSame('489.9390 thousand', Number::forHumans(489939, precision: 4));
        $this->assertSame('500.00000 million', Number::forHumans(500000000, precision: 5));

        $this->assertSame('1 million quadrillion', Number::forHumans(1000000000000000000000));
        $this->assertSame('1 billion quadrillion', Number::forHumans(1000000000000000000000000));
        $this->assertSame('1 trillion quadrillion', Number::forHumans(1000000000000000000000000000));
        $this->assertSame('1 quadrillion quadrillion', Number::forHumans(1000000000000000000000000000000));
        $this->assertSame('1 thousand quadrillion quadrillion', Number::forHumans(1000000000000000000000000000000000));

        $this->assertSame('0', Number::forHumans(0));
        $this->assertSame('0', Number::forHumans(0.0));
        $this->assertSame('0.00', Number::forHumans(0, 2));
        $this->assertSame('0.00', Number::forHumans(0.0, 2));
        $this->assertSame('-1', Number::forHumans(-1));
        $this->assertSame('-1.00', Number::forHumans(-1, precision: 2));
        $this->assertSame('-10', Number::forHumans(-10));
        $this->assertSame('-100', Number::forHumans(-100));
        $this->assertSame('-1 thousand', Number::forHumans(-1000));
        $this->assertSame('-1.23 thousand', Number::forHumans(-1234, precision: 2));
        $this->assertSame('-1.2 thousand', Number::forHumans(-1234, maxPrecision: 1));
        $this->assertSame('-1 million', Number::forHumans(-1000000));
        $this->assertSame('-1 billion', Number::forHumans(-1000000000));
        $this->assertSame('-1 trillion', Number::forHumans(-1000000000000));
        $this->assertSame('-1.1 trillion', Number::forHumans(-1100000000000, maxPrecision: 1));
        $this->assertSame('-1 quadrillion', Number::forHumans(-1000000000000000));
        $this->assertSame('-1 thousand quadrillion', Number::forHumans(-1000000000000000000));

        // A negative magnitude that rounds down to zero must not keep the sign.
        $this->assertSame('0', Number::forHumans(-0.4));
        $this->assertSame('0', Number::forHumans(-0.05));
        $this->assertSame('0', Number::forHumans(-0.4999));
        $this->assertSame('-0.40', Number::forHumans(-0.4, precision: 2));

        // Values below 0.001 must not be scaled up by a negative exponent.
        $this->assertSame('0', Number::forHumans(0.005));
        $this->assertSame('0', Number::forHumans(0.001));
        $this->assertSame('0', Number::forHumans(0.009));
        $this->assertSame('0', Number::forHumans(-0.005));
        $this->assertSame('0.005', Number::forHumans(0.005, precision: 3));
        $this->assertSame('-0.005', Number::forHumans(-0.005, precision: 3));

        $this->assertSame('999 thousand', Number::forHumans(999499));
        $this->assertSame('1 million', Number::forHumans(999500));
        $this->assertSame('1 million', Number::forHumans(999999));

        $this->assertSame('∞', Number::forHumans(INF));
        $this->assertSame('-∞', Number::forHumans(-INF));
        $this->assertSame('NaN', Number::forHumans(NAN));
    }

    public function testSummarize(): void
    {
        $this->assertSame('1', Number::abbreviate(1));
        $this->assertSame('1.00', Number::abbreviate(1, precision: 2));
        $this->assertSame('10', Number::abbreviate(10));
        $this->assertSame('100', Number::abbreviate(100));
        $this->assertSame('1K', Number::abbreviate(1000));
        $this->assertSame('1.00K', Number::abbreviate(1000, precision: 2));
        $this->assertSame('1K', Number::abbreviate(1000, maxPrecision: 2));
        $this->assertSame('1K', Number::abbreviate(1230));
        $this->assertSame('1.2K', Number::abbreviate(1230, maxPrecision: 1));
        $this->assertSame('1M', Number::abbreviate(1000000));
        $this->assertSame('1B', Number::abbreviate(1000000000));
        $this->assertSame('1T', Number::abbreviate(1000000000000));
        $this->assertSame('1Q', Number::abbreviate(1000000000000000));
        $this->assertSame('1KQ', Number::abbreviate(1000000000000000000));

        $this->assertSame('123', Number::abbreviate(123));
        $this->assertSame('1K', Number::abbreviate(1234));
        $this->assertSame('1.23K', Number::abbreviate(1234, precision: 2));
        $this->assertSame('12K', Number::abbreviate(12345));
        $this->assertSame('1M', Number::abbreviate(1234567));
        $this->assertSame('1B', Number::abbreviate(1234567890));
        $this->assertSame('1T', Number::abbreviate(1234567890123));
        $this->assertSame('1.23T', Number::abbreviate(1234567890123, precision: 2));
        $this->assertSame('1Q', Number::abbreviate(1234567890123456));
        $this->assertSame('1.23KQ', Number::abbreviate(1234567890123456789, precision: 2));
        $this->assertSame('490K', Number::abbreviate(489939));
        $this->assertSame('489.9390K', Number::abbreviate(489939, precision: 4));
        $this->assertSame('500.00000M', Number::abbreviate(500000000, precision: 5));

        $this->assertSame('1MQ', Number::abbreviate(1000000000000000000000));
        $this->assertSame('1BQ', Number::abbreviate(1000000000000000000000000));
        $this->assertSame('1TQ', Number::abbreviate(1000000000000000000000000000));
        $this->assertSame('1QQ', Number::abbreviate(1000000000000000000000000000000));
        $this->assertSame('1KQQ', Number::abbreviate(1000000000000000000000000000000000));

        $this->assertSame('0', Number::abbreviate(0));
        $this->assertSame('0', Number::abbreviate(0.0));
        $this->assertSame('0.00', Number::abbreviate(0, 2));
        $this->assertSame('0.00', Number::abbreviate(0.0, 2));
        $this->assertSame('-1', Number::abbreviate(-1));
        $this->assertSame('-1.00', Number::abbreviate(-1, precision: 2));
        $this->assertSame('-10', Number::abbreviate(-10));
        $this->assertSame('-100', Number::abbreviate(-100));
        $this->assertSame('-1K', Number::abbreviate(-1000));
        $this->assertSame('-1.23K', Number::abbreviate(-1234, precision: 2));
        $this->assertSame('-1.2K', Number::abbreviate(-1234, maxPrecision: 1));
        $this->assertSame('-1M', Number::abbreviate(-1000000));
        $this->assertSame('-1B', Number::abbreviate(-1000000000));
        $this->assertSame('-1T', Number::abbreviate(-1000000000000));
        $this->assertSame('-1.1T', Number::abbreviate(-1100000000000, maxPrecision: 1));
        $this->assertSame('-1Q', Number::abbreviate(-1000000000000000));
        $this->assertSame('-1KQ', Number::abbreviate(-1000000000000000000));

        // A negative magnitude that rounds down to zero must not keep the sign.
        $this->assertSame('0', Number::abbreviate(-0.4));
        $this->assertSame('0', Number::abbreviate(-0.05));

        // Values below 0.001 must not be scaled up by a negative exponent.
        $this->assertSame('0', Number::abbreviate(0.005));
        $this->assertSame('0', Number::abbreviate(0.001));
        $this->assertSame('0', Number::abbreviate(-0.005));
        $this->assertSame('0.005', Number::abbreviate(0.005, precision: 3));

        $this->assertSame('999K', Number::abbreviate(999499));
        $this->assertSame('1M', Number::abbreviate(999500));
        $this->assertSame('1M', Number::abbreviate(999999));
        $this->assertSame('1B', Number::abbreviate(999500000));
        $this->assertSame('1B', Number::abbreviate(999999999));

        Number::withLocale('de', fn () => $this->assertSame('1M', Number::abbreviate(999500)));
        Number::withLocale('fr', fn () => $this->assertSame('1M', Number::abbreviate(999500)));

        $this->assertSame('∞', Number::abbreviate(INF));
        $this->assertSame('-∞', Number::abbreviate(-INF));
        $this->assertSame('NaN', Number::abbreviate(NAN));
    }

    public function testPairs(): void
    {
        $this->assertSame([[0, 10], [10, 20], [20, 25]], Number::pairs(25, 10, 0, 0));
        $this->assertSame([[0, 9], [10, 19], [20, 25]], Number::pairs(25, 10, 0, 1));
        $this->assertSame([[1, 11], [11, 21], [21, 25]], Number::pairs(25, 10, 1, 0));
        $this->assertSame([[1, 10], [11, 20], [21, 25]], Number::pairs(25, 10, 1, 1));
        $this->assertSame([[0, 1000], [1000, 2000], [2000, 2500]], Number::pairs(2500, 1000, 0, 0));
        $this->assertSame([[0, 999], [1000, 1999], [2000, 2500]], Number::pairs(2500, 1000, 0, 1));
        $this->assertSame([[1, 1001], [1001, 2001], [2001, 2500]], Number::pairs(2500, 1000, 1, 0));
        $this->assertSame([[1, 1000], [1001, 2000], [2001, 2500]], Number::pairs(2500, 1000, 1, 1));
        $this->assertSame([[0, 2.5], [2.5, 5.0], [5.0, 7.5], [7.5, 10.0]], Number::pairs(10, 2.5, 0, 0));
        $this->assertSame([[0, 2.0], [2.5, 4.5], [5.0, 7.0], [7.5, 9.5], [10.0, 10]], Number::pairs(10, 2.5, 0, 0.5));
        $this->assertSame([[0.5, 3.0], [3.0, 5.5], [5.5, 8.0], [8.0, 10]], Number::pairs(10, 2.5, 0.5, 0));
        $this->assertSame([[0.5, 2.5], [3.0, 5.0], [5.5, 7.5], [8.0, 10.0]], Number::pairs(10, 2.5, 0.5, 0.5));
    }

    public function testPairsIncludesUpperBoundWhenItStartsANewPair(): void
    {
        $this->assertSame([[0, 9], [10, 19], [20, 20]], Number::pairs(20, 10));
        $this->assertSame([[0, 9], [10, 19], [20, 21]], Number::pairs(21, 10));
        $this->assertSame([[1, 3], [4, 6], [7, 9], [10, 10]], Number::pairs(10, 3, 1));
        $this->assertSame([[0, 10], [10, 20]], Number::pairs(20, 10, 0, 0));
        $this->assertSame([], Number::pairs(0, 10));
        $this->assertSame([], Number::pairs(5, 10, 10));
    }

    public function testPairsThrowsWhenByIsZero(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Number::pairs(100, 0);
    }

    public function testPairsWithNegativeByWorksLikePositive(): void
    {
        $this->assertSame(Number::pairs(100, 10), Number::pairs(100, -10));
    }

    public function testTrim(): void
    {
        $this->assertSame(12, Number::trim(12));
        $this->assertSame(120, Number::trim(120));
        $this->assertSame(12, Number::trim(12.0));
        $this->assertSame(12.3, Number::trim(12.3));
        $this->assertSame(12.3, Number::trim(12.30));
        $this->assertSame(12.3456789, Number::trim(12.3456789));
        $this->assertSame(12.3456789, Number::trim(12.34567890000));
        $this->assertSame(INF, Number::trim(INF));
        $this->assertSame(-INF, Number::trim(-INF));
        $this->assertNan(Number::trim(NAN));
    }

    #[RequiresPhpExtension('intl')]
    public function testParse(): void
    {
        $this->assertSame(1234.0, Number::parse('1,234'));
        $this->assertSame(1234.5, Number::parse('1,234.5'));
        $this->assertSame(1234.56, Number::parse('1,234.56'));
        $this->assertSame(-1234.56, Number::parse('-1,234.56'));

        $this->assertSame(1234.56, Number::parse('1.234,56', locale: 'de'));
        $this->assertSame(1234.56, Number::parse('1 234,56', locale: 'fr'));
    }

    #[RequiresPhpExtension('intl')]
    public function testParseInt(): void
    {
        $this->assertSame(1234, Number::parseInt('1,234'));
        $this->assertSame(1234, Number::parseInt('1,234.5'));
        $this->assertSame(-1234, Number::parseInt('-1,234.56'));

        $this->assertSame(1234, Number::parseInt('1.234', locale: 'de'));
        $this->assertSame(1234, Number::parseInt('1 234', locale: 'fr'));

        $this->assertSame(3000000000, Number::parseInt('3,000,000,000'));
        $this->assertSame(-3000000000, Number::parseInt('-3,000,000,000'));
        $this->assertSame(PHP_INT_MAX, Number::parseInt((string) PHP_INT_MAX));
    }

    #[RequiresPhpExtension('intl')]
    public function testParseFloat(): void
    {
        $this->assertSame(1234.0, Number::parseFloat('1,234'));
        $this->assertSame(1234.5, Number::parseFloat('1,234.5'));
        $this->assertSame(1234.56, Number::parseFloat('1,234.56'));
        $this->assertSame(-1234.56, Number::parseFloat('-1,234.56'));

        $this->assertSame(1234.56, Number::parseFloat('1.234,56', locale: 'de'));
        $this->assertSame(1234.56, Number::parseFloat('1 234,56', locale: 'fr'));
    }
}
