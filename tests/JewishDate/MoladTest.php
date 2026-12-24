<?php

/**
 * Zmanim PHP API
 * Copyright (C) 2019-2026 Zachary Weixelbaum
 *
 * This library is free software; you can redistribute it and/or modify it under
 * the terms of the GNU Lesser General Public License as published by the Free
 * Software Foundation; either version 2.1 of the License, or (at your option)
 * any later version.
 *
 * This library is distributed in the hope that it will be useful,but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU Lesser General Public License for more
 * details.
 *
 * You should have received a copy of the GNU Lesser General Public License along
 * with this library; if not, write to the Free Software Foundation, Inc.,
 * 51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA, or connect to:
 * http://www.gnu.org/licenses/old-licenses/lgpl-2.1.html
 */

use Carbon\Carbon;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\DataProvider;
use PhpZmanim\JewishDate;

/**
 * Coverage for the molad / Kiddush Levana / tekufa surface of PhpZmanim\JewishDate
 * (Java's JewishCalendar + JewishDate). Every expected value is ground truth generated
 * from the current KosherJava: JewishCalendar.getMolad()/getMoladAsInstant()/
 * getTchilasZmanKidushLevana{3,7}Days()/getSofZmanKidushLevana{BetweenMoldos,15Days}()/
 * getTekufaAsInstant(boolean)/getTekufasTishreiElapsedDays()/isBirkasHachamah().
 *
 * Java renders these as java.time.Instant; the PHP port returns Carbon, so each is compared
 * as its UTC ISO-8601 timestamp with millisecond resolution (matching the repo's other Instant
 * assertions and avoiding PHP's negative epoch-timestamp quirks for pre-1970 dates).
 */
class MoladTest extends TestCase
{
	/*
	|--------------------------------------------------------------------------
	| HELPERS
	|--------------------------------------------------------------------------
	*/

	private function assertInstant(string $expectedIso, ?Carbon $actual): void
	{
		$this->assertNotNull($actual);
		$this->assertSame($expectedIso, $actual->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'));
	}

	/*
	|--------------------------------------------------------------------------
	| MOLAD (getMolad + the four molad-based Kiddush Levana times)
	|--------------------------------------------------------------------------
	| The molad depends only on the Jewish year + month, so the fixture day is 1.
	*/

	#[Test]
	#[DataProvider('moladProvider')]
	public function molad(
		int $jy, int $jm,
		int $gy, int $gmo, int $gd, int $h, int $min, int $c,
		string $molad, string $t3, string $t7, string $sofBet, string $sof15
	): void
	{
		$date = JewishDate::create($jy, $jm, 1);

		$moladDate = $date->getMolad();
		$this->assertSame($gy, $moladDate->getGregorianYear());
		$this->assertSame($gmo, $moladDate->getGregorianMonth());
		$this->assertSame($gd, $moladDate->getGregorianDayOfMonth());
		$this->assertSame($h, $moladDate->getMoladHours());
		$this->assertSame($min, $moladDate->getMoladMinutes());
		$this->assertSame($c, $moladDate->getMoladChalakim());

		$this->assertInstant($molad, $date->getMoladAsCarbon());
		$this->assertInstant($t3, $date->getTchilasZmanKidushLevana3Days());
		$this->assertInstant($t7, $date->getTchilasZmanKidushLevana7Days());
		$this->assertInstant($sofBet, $date->getSofZmanKidushLevanaBetweenMoldos());
		$this->assertInstant($sof15, $date->getSofZmanKidushLevana15Days());
	}

	public static function moladProvider(): array
	{
		return [
			//                         jy    jm  gy    gmo gd  h   min c   molad (getMoladAsCarbon)     t3 (3 days)                  t7 (7 days)                  sofBet (between moldos)      sof15 (15 days)
			'Nissan 5784'         => [5784,  1,  2024, 4,  8,  22, 57, 7,  '2024-04-08T20:36:26.837Z',  '2024-04-11T20:36:26.837Z',  '2024-04-15T20:36:26.837Z',  '2024-04-23T14:58:28.503Z',  '2024-04-23T20:36:26.837Z'],
			'Tishrei 5784'        => [5784,  7,  2023, 9,  15, 5,  49, 0,  '2023-09-15T03:28:03.504Z',  '2023-09-18T03:28:03.504Z',  '2023-09-22T03:28:03.504Z',  '2023-09-29T21:50:05.170Z',  '2023-09-30T03:28:03.504Z'],
			'Adar II 5784 (leap)' => [5784, 13,  2024, 3,  10, 10, 13, 6,  '2024-03-10T07:52:23.504Z',  '2024-03-13T07:52:23.504Z',  '2024-03-17T07:52:23.504Z',  '2024-03-25T02:14:25.170Z',  '2024-03-25T07:52:23.504Z'],
			'Tishrei 5785'        => [5785,  7,  2024, 10, 3,  3,  21, 13, '2024-10-03T01:00:46.837Z',  '2024-10-06T01:00:46.837Z',  '2024-10-10T01:00:46.837Z',  '2024-10-17T19:22:48.503Z',  '2024-10-18T01:00:46.837Z'],
			'Adar 5785 (nonleap)' => [5785, 12,  2025, 2,  27, 19, 2,  0,  '2025-02-27T16:41:03.504Z',  '2025-03-02T16:41:03.504Z',  '2025-03-06T16:41:03.504Z',  '2025-03-14T11:03:05.170Z',  '2025-03-14T16:41:03.504Z'],
			'Av 5786'             => [5786,  5,  2026, 7,  14, 19, 30, 17, '2026-07-14T17:10:00.170Z',  '2026-07-17T17:10:00.170Z',  '2026-07-21T17:10:00.170Z',  '2026-07-29T11:32:01.836Z',  '2026-07-29T17:10:00.170Z'],
			'Nissan 5700 (<1970)' => [5700,  1,  1940, 4,  7,  16, 3,  12, '1940-04-07T13:42:43.504Z',  '1940-04-10T13:42:43.504Z',  '1940-04-14T13:42:43.504Z',  '1940-04-22T08:04:45.170Z',  '1940-04-22T13:42:43.504Z'],
			'Nissan 5800'         => [5800,  1,  2040, 3,  13, 11, 36, 6,  '2040-03-13T09:15:23.504Z',  '2040-03-16T09:15:23.504Z',  '2040-03-20T09:15:23.504Z',  '2040-03-28T03:37:25.170Z',  '2040-03-28T09:15:23.504Z'],
			'Tishrei 5000 (<1970)' => [5000, 7,  1239, 9,  7,  1,  42, 5,  '1239-09-06T23:21:20.170Z',  '1239-09-09T23:21:20.170Z',  '1239-09-13T23:21:20.170Z',  '1239-09-21T17:43:21.836Z',  '1239-09-21T23:21:20.170Z'],
			'Tishrei 6000'        => [6000,  7,  2239, 9,  28, 23, 45, 8,  '2239-09-28T21:24:30.170Z',  '2239-10-01T21:24:30.170Z',  '2239-10-05T21:24:30.170Z',  '2239-10-13T15:46:31.836Z',  '2239-10-13T21:24:30.170Z'],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| TEKUFA — days that HAVE a season change (getTekufaAsCarbon returns a value)
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('tekufaValueProvider')]
	public function tekufaValue(int $gy, int $gmo, int $gd, string $falseIso, string $trueIso, int $tishreiElapsed): void
	{
		$date = JewishDate::createFromDate($gy, $gmo, $gd);

		$this->assertInstant($falseIso, $date->getTekufaAsCarbon(false));
		$this->assertInstant($trueIso, $date->getTekufaAsCarbon(true));
		$this->assertSame($tishreiElapsed, $date->getTekufasTishreiElapsedDays());
	}

	public static function tekufaValueProvider(): array
	{
		return [
			//                          gy    gmo gd  getTekufaAsCarbon(false)     getTekufaAsCarbon(true)      tishreiElapsed
			'Tekufas Teves 5784'   => [2024, 1,  7,  '2024-01-07T02:30:00.000Z',  '2024-01-07T02:09:03.504Z',  79],
			'Tekufas Nissan 5784'  => [2024, 4,  7,  '2024-04-07T10:00:00.000Z',  '2024-04-07T09:39:03.504Z',  170],
			'Tekufas Tishrei 5785' => [2024, 10, 7,  '2024-10-07T01:00:00.000Z',  '2024-10-07T00:39:03.504Z',  -12],
			'Tekufas Teves 5785'   => [2025, 1,  6,  '2025-01-06T08:30:00.000Z',  '2025-01-06T08:09:03.504Z',  79],
			'Tekufas Tammuz 5785'  => [2025, 7,  8,  '2025-07-07T23:30:00.000Z',  '2025-07-07T23:09:03.504Z',  262],
			'Tekufas Nissan 5786'  => [2026, 4,  8,  '2026-04-07T22:00:00.000Z',  '2026-04-07T21:39:03.504Z',  171],

			// Season changes less than 6 hours into the Hebrew day, so the tekufa lands on the
			// previous Gregorian date. KosherJava threw a DateTimeException on these until the
			// negative-hours fix; the port already rolled back correctly and now has ground truth.
			'Tekufas Tammuz 5784'  => [2024, 7,  8,  '2024-07-07T17:30:00.000Z',  '2024-07-07T17:09:03.504Z',  262],
			'Tekufas Nissan 5785'  => [2025, 4,  8,  '2025-04-07T16:00:00.000Z',  '2025-04-07T15:39:03.504Z',  171],
			'Tekufas Teves 5787'   => [2027, 1,  7,  '2027-01-06T20:30:00.000Z',  '2027-01-06T20:09:03.504Z',  80],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| TEKUFA — ordinary days with no season change (getTekufaAsCarbon is null)
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('tekufaNullProvider')]
	public function tekufaNull(int $gy, int $gmo, int $gd, int $tishreiElapsed): void
	{
		$date = JewishDate::createFromDate($gy, $gmo, $gd);

		$this->assertNull($date->getTekufaAsCarbon(false));
		$this->assertNull($date->getTekufaAsCarbon(true));
		$this->assertSame($tishreiElapsed, $date->getTekufasTishreiElapsedDays());
	}

	public static function tekufaNullProvider(): array
	{
		return [
			'2025-01-01' => [2025, 1,  1,  74],
			'2025-06-15' => [2025, 6,  15, 239],
			'2024-08-20' => [2024, 8,  20, 305],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| MOLAD SUB-SECOND PRECISION
	|--------------------------------------------------------------------------
	| A chelek is 10/3 of a second, so the molad always carries a fraction of .0, .333... or
	| .666... seconds. Java keeps it in nanoseconds; Carbon's resolution is microseconds, so the
	| port pins Java's value truncated to the microsecond. Asserting at millisecond resolution
	| (as the fixtures above do) would not notice the remainder being dropped entirely.
	*/

	#[Test]
	#[DataProvider('moladMicrosecondProvider')]
	public function moladKeepsMicrosecondPrecision(int $gy, int $gmo, int $gd, string $molad, string $sofBetweenMoldos): void
	{
		$date = JewishDate::createFromDate($gy, $gmo, $gd);

		$this->assertSame($molad, $date->getMoladAsCarbon()->utc()->format('Y-m-d\TH:i:s.u\Z'));
		$this->assertSame($sofBetweenMoldos, $date->getSofZmanKidushLevanaBetweenMoldos()->utc()->format('Y-m-d\TH:i:s.u\Z'));
	}

	public static function moladMicrosecondProvider(): array
	{
		return [
			//                gy    gmo gd  getMoladAsCarbon()             getSofZmanKidushLevanaBetweenMoldos()
			'remainder .666' => [2020, 1,  1,  '2019-12-26T17:41:30.170666Z', '2020-01-10T12:03:31.836666Z'],
			'remainder .0'   => [2020, 2,  1,  '2020-01-25T06:25:33.504000Z', '2020-02-09T00:47:35.170000Z'],
			'remainder .333' => [2020, 3,  1,  '2020-02-23T19:09:36.837333Z', '2020-03-09T13:31:38.503333Z'],
			'2026 Teves'     => [2026, 1,  15, '2025-12-20T00:01:36.837333Z', '2026-01-03T18:23:38.503333Z'],
			'2026 Tammuz'    => [2026, 6,  21, '2026-06-15T04:25:56.837333Z', '2026-06-29T22:47:58.503333Z'],
			'2031 Cheshvan'  => [2031, 11, 4,  '2031-10-16T04:53:36.837333Z', '2031-10-30T23:15:38.503333Z'],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| BIRKAS HACHAMAH (once every 28 years)
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('birkasHachamahProvider')]
	public function birkasHachamah(int $gy, int $gmo, int $gd, bool $expected): void
	{
		$date = JewishDate::createFromDate($gy, $gmo, $gd);

		$this->assertSame($expected, $date->isBirkasHachamah());
	}

	public static function birkasHachamahProvider(): array
	{
		return [
			'5769 - the day'      => [2009, 4, 8,  true],
			'5797 - the day'      => [2037, 4, 8,  true],
			'5769 - day before'   => [2009, 4, 7,  false],
			'5769 - day after'    => [2009, 4, 9,  false],
			'ordinary 2025-01-01' => [2025, 1, 1,  false],
			'ordinary 2000-01-01' => [2000, 1, 1,  false],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| RETURNED TIMEZONE
	|--------------------------------------------------------------------------
	| The instants above are the Java ground truth. Java hands these back as a
	| zone-less java.time.Instant, so the timezone the Carbon carries is a PHP
	| representation detail — pinned here because it is documented behavior and
	| because switching to Asia/Jerusalem would silently shift summer moldos.
	*/

	#[Test]
	public function moladAndTekufaAreReturnedInJerusalemStandardTime(): void
	{
		$molad = JewishDate::create(5784, 7, 1)->getMoladAsCarbon();

		$this->assertSame(7200, $molad->getOffset());
		$this->assertSame('2023-09-15 05:28:03.504', $molad->format('Y-m-d H:i:s.v'));

		$tekufa = JewishDate::createFromDate(2024, 4, 7)->getTekufaAsCarbon(false);
		$this->assertNotNull($tekufa);
		$this->assertSame(7200, $tekufa->getOffset());
	}

	#[Test]
	public function moladUsesAFixedOffsetAndDoesNotFollowIsraeliDst(): void
	{
		// Av 5784 falls in August. Asia/Jerusalem would be +3 there; a fixed GMT+2 stays +2,
		// which is correct since the molad is reckoned in standard time.
		$summer = JewishDate::create(5784, 5, 1)->getMoladAsCarbon();

		$this->assertSame(7200, $summer->getOffset());
		$this->assertSame('2024-08-04T23:32:40.170Z', $summer->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'));
	}

	#[Test]
	public function moladCanBeRenderedInAnotherTimezoneWithoutChangingTheInstant(): void
	{
		$molad = JewishDate::create(5784, 7, 1)->getMoladAsCarbon();
		$newYork = $molad->copy()->setTimezone('America/New_York');

		$this->assertTrue($molad->equalTo($newYork));
		$this->assertSame('2023-09-14 23:28:03', $newYork->format('Y-m-d H:i:s'));
	}

	/*
	|--------------------------------------------------------------------------
	| GREGORIAN YEAR 0 AND EARLIER
	|--------------------------------------------------------------------------
	| KosherJava ground truth (UT_JewishDateNavigation, UT_GregorianDateConversion).
	*/

	#[Test]
	public function moladInGregorianYear0(): void
	{
		$molad = JewishDate::create(3761, JewishDate::TEVES, 20)->getMolad();

		$this->assertSame(0, $molad->getGregorianYear());
		$this->assertSame(12, $molad->getGregorianMonth());
		$this->assertSame(12, $molad->getGregorianDayOfMonth());
		$this->assertSame(3, $molad->getDayOfWeek());
		$this->assertSame(20, $molad->getMoladHours());
		$this->assertSame(7, $molad->getMoladMinutes());
		$this->assertSame(2, $molad->getMoladChalakim());
	}

	#[Test]
	#[DataProvider('moladBeforeYear1Provider')]
	public function moladBeforeGregorianYear1(int $molad, array $gregorian, array $jewish, int $dayOfWeek): void
	{
		$date = new JewishDate($molad);

		$this->assertSame($gregorian, [$date->getGregorianYear(), $date->getGregorianMonth(), $date->getGregorianDayOfMonth()]);
		$this->assertSame($jewish, [$date->getJewishYear(), $date->getJewishMonth(), $date->getJewishDayOfMonth()]);
		$this->assertSame($dayOfWeek, $date->getDayOfWeek());
	}

	public static function moladBeforeYear1Provider(): array
	{
		return [
			'molad tohu'                => [31524,       [-3760, 9, 6],  [0, 6, 29],     1],
			'Rosh Hashana of year 1'    => [51840,       [-3760, 9, 7],  [1, 7, 1],      2],
			'molad of Tishrei 3000'     => [28391472360, [-761, 8, 24],  [2999, 6, 29],  4],
			'leap day of year -400'     => [31804513920, [-400, 2, 29],  [3360, 12, 28], 3],
			'1 March of year -100'      => [34644646080, [-100, 3, 1],   [3660, 12, 13], 5],
			'leap day of year -4'       => [35553479040, [-4, 2, 29],    [3756, 12, 23], 5],
			'leap day of year 0'        => [35591348160, [0, 2, 29],     [3760, 13, 7],  3],
			'last day of year 0'        => [35599279680, [0, 12, 31],    [3761, 10, 17], 1],
			'first day of year 1'       => [35599305600, [1, 1, 1],      [3761, 10, 18], 2],
		];
	}
}
