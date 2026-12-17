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
use PhpZmanim\Zman;
use PhpZmanim\GeoLocation;

/**
 * Behavioral coverage for ZmanimCalendar, mirroring KosherJava's ZmanimCalendarTest. Every zero-argument
 * zman getter is pinned against KosherJava's own output for the fixture (Lakewood, NJ on 2017-10-17), and
 * the elevation toggle is verified to actually move the sunrise-based zmanim.
 */
class ZmanimCalendarTest extends TestCase
{
	/*
	|--------------------------------------------------------------------------
	| LOCATIONS
	|--------------------------------------------------------------------------
	| Lakewood, NJ - KosherJava's canonical reference location (TestLocations.lakewood()).
	*/

	private const NJ = ['lat' => 40.0721087, 'lon' => -74.2400243, 'elev' => 15, 'tz' => 'America/New_York'];

	/*
	|--------------------------------------------------------------------------
	| HELPERS
	|--------------------------------------------------------------------------
	*/

	private function fixtureCalendar(): Zman
	{
		return $this->calendarFor(2017, 10, 17);
	}

	private function calendarFor(int $year, int $month, int $day): Zman
	{
		return Zman::create($year, $month, $day, self::NJ['lat'], self::NJ['lon'], self::NJ['elev'], self::NJ['tz']);
	}

	/**
	 * Assert a returned time matches the KosherJava instant (a UTC ISO-8601 string),
	 * or null when the event does not occur. PHP is microsecond precision and Java
	 * nanosecond, so compare the absolute instant to within a millisecond.
	 */
	private function assertInstant(?string $expectedIso, ?Carbon $actual): void
	{
		if ($expectedIso === null) {
			$this->assertNull($actual);

			return;
		}

		$this->assertNotNull($actual);
		$this->assertEqualsWithDelta(
			Carbon::parse($expectedIso, 'UTC')->getPreciseTimestamp() / 1e6,
			$actual->getPreciseTimestamp() / 1e6,
			0.001
		);
	}

	/*
	|--------------------------------------------------------------------------
	| DATA PROVIDERS
	|--------------------------------------------------------------------------
	| Expected values are KosherJava ground truth (default NOAA calculator, sea level)
	| for Lakewood, NJ on 2017-10-17, taken from KosherJava's ZmanimCalendarTest.
	*/

	public static function zmanimProvider(): array
	{
		return [
			'alos 16.1 degrees' => ['getAlos16Point1Degrees', '2017-10-17T09:49:30.219906135Z'],
			'alos 72' => ['getAlos72Minutes', '2017-10-17T09:57:51.403184642Z'],
			'sof zman shma GRA' => ['getSofZmanShmaGRA', '2017-10-17T13:55:53.352746510Z'],
			'sof zman shma MGA 72' => ['getSofZmanShmaMGA72Minutes', '2017-10-17T13:19:53.352746510Z'],
			'sof zman tfila GRA' => ['getSofZmanTfilaGRA', '2017-10-17T14:51:14.002600466Z'],
			'sof zman tfila MGA 72' => ['getSofZmanTfilaMGA72Minutes', '2017-10-17T14:27:14.002600466Z'],
			'chatzos hayom' => ['getChatzosHayom', '2017-10-17T16:42:12.781249470Z'],
			'chatzos as half day' => ['getChatzosHayomAsHalfDay', '2017-10-17T16:41:55.302308378Z'],
			'chatzos halayla' => ['getChatzosHalayla', '2017-10-18T04:42:06.833038724Z'],
			'mincha gedola GRA' => ['getMinchaGedolaGRA', '2017-10-17T17:09:35.627235356Z'],
			'mincha ketana GRA' => ['getMinchaKetanaGRA', '2017-10-17T19:55:37.576797224Z'],
			'plag hamincha GRA' => ['getPlagHaminchaGRA', '2017-10-17T21:04:48.389114669Z'],
			'candle lighting' => ['getCandleLighting', '2017-10-17T21:55:59.201432122Z'],
			'tzais 72' => ['getTzais72Minutes', '2017-10-17T23:25:59.201432122Z'],
			'tzais geonim 8.5 degrees' => ['getTzaisGeonim8Point5Degrees', '2017-10-17T22:54:29.772724455Z'],
		];
	}

	public static function shaahZmanisProvider(): array
	{
		// KosherJava returns a Duration; the PHP port returns the length in milliseconds.
		// GRA: PT55M20.649853956S, MGA 72: PT1H7M20.649853956S.
		return [
			'shaah zmanis GRA' => ['getShaahZmanisGRA', 3320649.853956],
			'shaah zmanis MGA 72' => ['getShaahZmanis72Minutes', 4040649.853956],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| ZMANIM (Lakewood, NJ 2017-10-17)
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('zmanimProvider')]
	public function zmanim(string $method, ?string $expected): void
	{
		$this->assertInstant($expected, $this->fixtureCalendar()->$method());
	}

	#[Test]
	#[DataProvider('shaahZmanisProvider')]
	public function shaahZmanis(string $method, float $expectedMillis): void
	{
		$this->assertEqualsWithDelta($expectedMillis, $this->fixtureCalendar()->$method(), 1);
	}

	#[Test]
	public function chametzZmanimAreNullWhenNotErevPesach(): void
	{
		$calendar = $this->fixtureCalendar();
		$sunrise = $calendar->getSeaLevelSunrise();
		$sunset = $calendar->getSeaLevelSunset();

		$this->assertNull($calendar->getSofZmanBiurChametz($sunrise, $sunset, true));
		$this->assertNull($calendar->getSofZmanAchilasChametz($sunrise, $sunset, true));
	}

	#[Test]
	public function chametzZmanimReturnTimesOnErevPesach(): void
	{
		$calendar = $this->calendarFor(2017, 4, 10); // Erev Pesach (14 Nissan 5777)
		$sunrise = $calendar->getSeaLevelSunrise();
		$sunset = $calendar->getSeaLevelSunset();

		$this->assertInstanceOf(Carbon::class, $calendar->getSofZmanBiurChametz($sunrise, $sunset, true));
		$this->assertInstanceOf(Carbon::class, $calendar->getSofZmanAchilasChametz($sunrise, $sunset, true));
	}

	/*
	|--------------------------------------------------------------------------
	| ELEVATION TOGGLE
	|--------------------------------------------------------------------------
	*/

	#[Test]
	public function elevationToggleAffectsZmanim(): void
	{
		$calendar = $this->fixtureCalendar();
		$default = $calendar->getUseElevation();
		$atDefault = $calendar->getSofZmanShmaGRA();

		$calendar->setUseElevation(!$default);
		$toggled = $calendar->getSofZmanShmaGRA();

		$this->assertNotEquals($atDefault->getPreciseTimestamp(), $toggled->getPreciseTimestamp());
	}

	/*
	|--------------------------------------------------------------------------
	| ASSUR BEMELACHA
	|--------------------------------------------------------------------------
	*/

	#[Test]
	public function isAssurBemelacha(): void
	{
		// Erev Shabbos (Friday)
		$erevShabbos = $this->calendarFor(2024, 11, 8);
		$sunset = $erevShabbos->getSunset();
		$tzais = $erevShabbos->getTzaisGeonim8Point5Degrees();

		// Before sunset on Friday - not yet assur
		$this->assertFalse($erevShabbos->isAssurBemelacha($sunset->copy()->subMinutes(30), $tzais, false));
		// After sunset on Friday - assur (Shabbos begins)
		$afterSunset = $sunset->copy()->addMinutes(10);
		$this->assertTrue($erevShabbos->isAssurBemelacha($afterSunset, $tzais, false));
		// After tzais on Friday - still assur (during Shabbos)
		$this->assertTrue($erevShabbos->isAssurBemelacha($tzais->copy()->addMinutes(10), $tzais, false));

		// Shabbos day
		$shabbos = $this->calendarFor(2024, 11, 9);
		$tzaisShabbos = $shabbos->getTzaisGeonim8Point5Degrees();
		// During Shabbos day (before tzais) - assur
		$this->assertTrue($shabbos->isAssurBemelacha($tzaisShabbos->copy()->subHours(6), $tzaisShabbos, false));
		// After tzais on Shabbos - not assur (Shabbos ends)
		$this->assertFalse($shabbos->isAssurBemelacha($tzaisShabbos->copy()->addMinutes(10), $tzaisShabbos, false));

		// Regular weekday (Thursday) - never assur
		$weekday = $this->calendarFor(2024, 11, 7);
		$tzaisWeekday = $weekday->getTzaisGeonim8Point5Degrees();
		$this->assertFalse($weekday->isAssurBemelacha($tzaisWeekday->copy()->subMinutes(30), $tzaisWeekday, false));
		$this->assertFalse($weekday->isAssurBemelacha($tzaisWeekday->copy()->addMinutes(10), $tzaisWeekday, false));

		// Shabbos behaves the same in Israel and the Diaspora
		$this->assertTrue($erevShabbos->isAssurBemelacha($afterSunset, $tzais, true));
		$this->assertTrue($erevShabbos->isAssurBemelacha($afterSunset, $tzais, false));
	}

	/*
	|--------------------------------------------------------------------------
	| ISASSURBEMELACHA WHEN A DAY BOUNDARY CAN'T BE DETERMINED
	|--------------------------------------------------------------------------
	| KosherJava ground truth for Tromso in the polar night, at noon local time, with
	| getTzaisGeonim8Point5Degrees() as tzais.
	*/

	private function tromso(int $year, int $month, int $day): Zman
	{
		return Zman::create($year, $month, $day, 69.6492, 18.9553, 0, 'Europe/Oslo');
	}

	#[Test]
	public function isAssurBemelachaThrowsWhenErevShabbosHasNoSunset(): void
	{
		$zman = $this->tromso(2026, 12, 18);

		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage("Sunset can't be determined for 2026-12-18 at this location; whether melacha is prohibited can't be determined");
		$zman->isAssurBemelacha(Carbon::create(2026, 12, 18, 12, 0, 0, 'Europe/Oslo'), $zman->getTzaisGeonim8Point5Degrees(), false);
	}

	#[Test]
	public function isAssurBemelachaThrowsWhenShabbosHasNoTzais(): void
	{
		$zman = $this->tromso(2026, 12, 19);

		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage("Tzais can't be determined for 2026-12-19 at this location; whether melacha is prohibited can't be determined");
		$zman->isAssurBemelacha(Carbon::create(2026, 12, 19, 12, 0, 0, 'Europe/Oslo'), null, false);
	}

	#[Test]
	public function isAssurBemelachaOnShabbosNeedsOnlyTzais(): void
	{
		$zman = $this->tromso(2026, 12, 19);

		$this->assertTrue($zman->isAssurBemelacha(Carbon::create(2026, 12, 19, 12, 0, 0, 'Europe/Oslo'), $zman->getTzaisGeonim8Point5Degrees(), false));
	}

	#[Test]
	public function isAssurBemelachaOnAWeekdayAcceptsANullTzais(): void
	{
		$zman = $this->tromso(2026, 1, 16);

		$this->assertFalse($zman->isAssurBemelacha(Carbon::create(2026, 1, 16, 12, 0, 0, 'Europe/Oslo'), null, false));
	}

	/*
	|--------------------------------------------------------------------------
	| HORIZON ELEVATION
	|--------------------------------------------------------------------------
	| KosherJava ground truth for Jerusalem (800 m) on 2026-03-20, flat and with the sunrise
	| horizon at 300 m and the sunset horizon at 900 m. getSunrise() and getSunset() always use
	| elevation; zmanim built on elevation-adjusted sunrise or sunset follow setUseElevation().
	*/

	public static function horizonProvider(): array
	{
		return [
			'flat, elevation off' => [0, 0, false, '2026-03-20T03:38:55.911Z', '2026-03-20T15:54:46.796Z', '2026-03-20T02:31:12.002Z', '2026-03-20T17:02:30.344Z'],
			'flat, elevation on' => [0, 0, true, '2026-03-20T03:38:55.911Z', '2026-03-20T15:54:46.796Z', '2026-03-20T02:26:55.911Z', '2026-03-20T17:06:46.796Z'],
			'hills, elevation off' => [300, 900, false, '2026-03-20T03:39:49.543Z', '2026-03-20T15:50:30.344Z', '2026-03-20T02:31:12.002Z', '2026-03-20T17:02:30.344Z'],
			'hills, elevation on' => [300, 900, true, '2026-03-20T03:39:49.543Z', '2026-03-20T15:50:30.344Z', '2026-03-20T02:27:49.543Z', '2026-03-20T17:02:30.344Z'],
		];
	}

	#[Test]
	#[DataProvider('horizonProvider')]
	public function horizonElevation(float $sunriseHorizon, float $sunsetHorizon, bool $useElevation, string $sunrise, string $sunset, string $alos72, string $tzais72): void
	{
		$geoLocation = GeoLocation::create(31.7683, 35.2137, 800, 'Asia/Jerusalem')
			->setHorizonElevationAtSunrise($sunriseHorizon)
			->setHorizonElevationAtSunset($sunsetHorizon);
		$zman = (new Zman(2026, 3, 20, $geoLocation))->setUseElevation($useElevation);

		$this->assertInstant($sunrise, $zman->getSunrise());
		$this->assertInstant($sunset, $zman->getSunset());
		$this->assertInstant($alos72, $zman->getAlos72Minutes());
		$this->assertInstant($tzais72, $zman->getTzais72Minutes());
		$this->assertInstant('2026-03-20T03:43:12.002Z', $zman->getSeaLevelSunrise());
	}
}
