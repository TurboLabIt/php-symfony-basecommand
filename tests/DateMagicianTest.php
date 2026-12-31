<?php
namespace TurboLabIt\BaseCommand\tests;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TurboLabIt\BaseCommand\Service\DateMagician;


class DateMagicianTest extends TestCase
{
    protected DateMagician $o;


    #[\Override]
    protected function setUp() : void
    {
        $this->o = new DateMagician();
    }


    /** both kinds of date: a project may use either */
    public static function dateClassProvider() : iterable
    {
        yield 'DateTime'            => [DateTime::class];
        yield 'DateTimeImmutable'   => [DateTimeImmutable::class];
    }


    #[DataProvider('dateClassProvider')]
    public function testIntlFormat(string $dateClass)
    {
        $date = new $dateClass('2023-09-18 09:30:00', new DateTimeZone('Europe/Rome'));

        $this->assertEquals('lunedì 18 settembre 2023', $this->o->intlFormat($date, DateMagician::INTL_FORMAT_IT_DATE_COMPLETE));
        $this->assertEquals('18 settembre 09:30', $this->o->intlFormat($date, DateMagician::INTL_FORMAT_DAY_MONTH_TIME));
    }


    #[DataProvider('dateClassProvider')]
    public function testIntlFormatWritesTheDateInItsOwnTimeZone(string $dateClass)
    {
        // already the 19th in Rome
        $date = new $dateClass('2023-09-18 23:30:00', new DateTimeZone('UTC'));
        $this->assertEquals('18 settembre 23:30', $this->o->intlFormat($date, DateMagician::INTL_FORMAT_DAY_MONTH_TIME));
    }


    #[DataProvider('dateClassProvider')]
    public function testIntlFormatLeavesTheDateAsItIs(string $dateClass)
    {
        $date = new $dateClass('2023-09-18 09:30:00', new DateTimeZone('UTC'));
        $this->o->intlFormat($date, DateMagician::INTL_FORMAT_IT_DATE_COMPLETE);
        $this->assertEquals('2023-09-18 09:30:00 UTC', $date->format('Y-m-d H:i:s T'));
    }


    #[DataProvider('dateClassProvider')]
    public function testIsHoliday(string $dateClass)
    {
        // Easter 2026 is on April 5th, and its Monday on the 6th
        foreach(['2026-01-01', '2026-04-05', '2026-04-06', '2026-04-25', '2026-08-15', '2026-12-25'] as $holiday) {
            $this->assertTrue( $this->o->isHoliday(new $dateClass($holiday)), $holiday );
        }

        foreach(['2026-04-07', '2026-11-23'] as $workday) {
            $this->assertFalse( $this->o->isHoliday(new $dateClass($workday)), $workday );
        }
    }
}
