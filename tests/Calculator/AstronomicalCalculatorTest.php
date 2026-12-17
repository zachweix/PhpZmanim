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
use PhpZmanim\Calculator\AstronomicalCalculator;
use PhpZmanim\Calculator\NoaaCalculator;
use PhpZmanim\Calculator\MeeusCalculator;
use PhpZmanim\Calculator\SunTimesCalculator;
use PhpZmanim\Calculator\SPACalculator;
use PhpZmanim\GeoLocation;

class AstronomicalCalculatorTest extends TestCase
{
	/*
	|--------------------------------------------------------------------------
	| DATA PROVIDERS
	|--------------------------------------------------------------------------
	| Every concrete calculator inherits create()/getDefault() from the abstract
	| base, so create() must resolve to the right subclass via new static().
	*/

	public static function calculatorProvider(): array
	{
		return [
			'Noaa'     => [NoaaCalculator::class],
			'Meeus'    => [MeeusCalculator::class],
			'SunTimes' => [SunTimesCalculator::class],
			'SPA'      => [SPACalculator::class],
		];
	}

	/*
	|--------------------------------------------------------------------------
	| CREATE / GET DEFAULT
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('calculatorProvider')]
	public function createFactoryMatchesConstructor(string $class): void
	{
		$created = $class::create();
		$constructed = new $class();

		$this->assertInstanceOf($class, $created);
		$this->assertNotSame($constructed, $created);
		$this->assertEquals($constructed, $created);
	}

	#[Test]
	public function getDefaultReturnsNoaaCalculator(): void
	{
		$default = AstronomicalCalculator::getDefault();

		$this->assertInstanceOf(NoaaCalculator::class, $default);
		$this->assertEquals(NoaaCalculator::create(), $default);
	}

	/*
	|--------------------------------------------------------------------------
	| CLONEABLE
	|--------------------------------------------------------------------------
	*/

	#[Test]
	public function copyReturnsIndependentClone(): void
	{
		$calculator = NoaaCalculator::create()->setRefraction(0.5);
		$copy = $calculator->copy();

		$this->assertNotSame($calculator, $copy);
		$this->assertEquals($copy->getRefraction(), 0.5);

		$copy->setRefraction(0.9);
		$this->assertEquals($calculator->getRefraction(), 0.5);
		$this->assertEquals($copy->getRefraction(), 0.9);
	}

	/*
	|--------------------------------------------------------------------------
	| TUNING CONSTANTS
	|--------------------------------------------------------------------------
	| Defaults and the setSolarRadius() side effect are ground truth from
	| KosherJava's AstronomicalCalculator (getRefraction/getSolarRadius/
	| getEarthRadius/isUseApparentSolarRadius/setSolarRadius).
	*/

	#[Test]
	public function tuningConstantDefaultsMatchJava(): void
	{
		$calculator = NoaaCalculator::create();

		$this->assertEqualsWithDelta(0.5666666666666667, $calculator->getRefraction(), 1e-15);
		$this->assertEqualsWithDelta(0.26666666666666666, $calculator->getSolarRadius(), 1e-15);
		$this->assertEqualsWithDelta(6371.0088, $calculator->getEarthRadius(), 1e-15);
		$this->assertTrue($calculator->getUseApparentSolarRadius());
	}

	#[Test]
	public function setSolarRadiusTurnsOffTheApparentSolarRadius(): void
	{
		$calculator = NoaaCalculator::create();
		$this->assertTrue($calculator->getUseApparentSolarRadius());

		$calculator->setSolarRadius(0.5);

		$this->assertEqualsWithDelta(0.5, $calculator->getSolarRadius(), 1e-15);
		$this->assertFalse($calculator->getUseApparentSolarRadius());

		// and it can be turned back on
		$calculator->setUseApparentSolarRadius(true);
		$this->assertTrue($calculator->getUseApparentSolarRadius());
	}

	#[Test]
	public function useApparentSolarRadiusSetterIsFluent(): void
	{
		$calculator = NoaaCalculator::create();

		$this->assertSame($calculator, $calculator->setUseApparentSolarRadius(false));
		$this->assertFalse($calculator->getUseApparentSolarRadius());
	}

	#[Test]
	public function setSolarRadiusRejectsNegativeValues(): void
	{
		$this->expectException(InvalidArgumentException::class);

		NoaaCalculator::create()->setSolarRadius(-1.0);
	}

	/*
	|--------------------------------------------------------------------------
	| HORIZON ELEVATION
	|--------------------------------------------------------------------------
	| KosherJava ground truth for 2026-03-20 at 31.7683, 35.2137, 800 m. "hills" has the
	| sunrise horizon at 300 m and the sunset horizon at 900 m, so sunrise uses a 500 m
	| observer height and sunset uses none; "high" puts both horizons above the observer.
	*/

	public static function horizonProvider(): array
	{
		return [
			'Noaa'     => [NoaaCalculator::class,     3.66376207, 15.84176238, 3.64886441, 15.91299911, 3.72000072],
			'Meeus'    => [MeeusCalculator::class,    3.66383551, 15.84168211, 3.64893783, 15.91291891, 3.72007424],
			'SPA'      => [SPACalculator::class,      3.66408692, 15.84154711, 3.64918924, 15.91278395, 3.72032569],
			'SunTimes' => [SunTimesCalculator::class, 3.67252423, 15.83960104, 3.65761388, 15.91080144, 3.72881152],
		];
	}

	#[Test]
	#[DataProvider('horizonProvider')]
	public function sunriseAndSunsetUseTheirOwnHorizon(string $class, float $hillsRise, float $hillsSet, float $flatRise, float $flatSet, float $seaLevelRise): void
	{
		$date = Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC');
		$flat = GeoLocation::create(latitude: 31.7683, longitude: 35.2137, elevation: 800);
		$hills = $flat->copy()->setHorizonElevationAtSunrise(300)->setHorizonElevationAtSunset(900);
		$high = $flat->copy()->setHorizonElevationAtSunrise(1000)->setHorizonElevationAtSunset(1000);
		$calculator = new $class();

		$this->assertEqualsWithDelta($hillsRise, $calculator->getUTCSunrise($date, $hills, 90, true), 1e-8);
		$this->assertEqualsWithDelta($hillsSet, $calculator->getUTCSunset($date, $hills, 90, true), 1e-8);
		$this->assertEqualsWithDelta($flatRise, $calculator->getUTCSunrise($date, $flat, 90, true), 1e-8);
		$this->assertEqualsWithDelta($flatSet, $calculator->getUTCSunset($date, $flat, 90, true), 1e-8);
		$this->assertEqualsWithDelta($seaLevelRise, $calculator->getUTCSunrise($date, $high, 90, true), 1e-8);
		$this->assertEqualsWithDelta($seaLevelRise, $calculator->getUTCSunrise($date, $flat, 90, false), 1e-8);
		$this->assertEqualsWithDelta($hillsSet, $calculator->getUTCSunset($date, $high, 90, true), 1e-8);
	}

	/*
	|--------------------------------------------------------------------------
	| RESULT CACHE
	|--------------------------------------------------------------------------
	*/

	#[Test]
	#[DataProvider('calculatorProvider')]
	public function cachedResultsMatchUncachedResults(string $class): void
	{
		$date = Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC');
		$geo = GeoLocation::create(latitude: 40.0828, longitude: -74.2094, elevation: 20);
		$cached = new $class();
		$uncached = (new $class())->setUseResultCache(false);

		$this->assertTrue($cached->getUseResultCache());
		$this->assertFalse($uncached->getUseResultCache());

		for ($i = 0; $i < 2; $i++) {
			$this->assertSame($uncached->getUTCSunrise($date, $geo, 90, true), $cached->getCachedUTCSunrise($date, $geo, 90, true));
			$this->assertSame($uncached->getUTCSunset($date, $geo, 108, false), $cached->getCachedUTCSunset($date, $geo, 108, false));
			$this->assertSame($uncached->getUTCNoon($date, $geo), $cached->getCachedUTCNoon($date, $geo));
			$this->assertSame($uncached->getUTCMidnight($date, $geo), $cached->getCachedUTCMidnight($date, $geo));
		}
	}

	#[Test]
	public function theCacheIsKeyedByLocationAndDate(): void
	{
		$calculator = new NoaaCalculator();
		$date = Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC');
		$geo = GeoLocation::create(latitude: 40.0828, longitude: -74.2094, elevation: 20);
		$first = $calculator->getCachedUTCSunrise($date, $geo, 90, true);

		$this->assertNotSame($first, $calculator->getCachedUTCSunrise($date, $geo->copy()->setElevation(500), 90, true));
		$this->assertNotSame($first, $calculator->getCachedUTCSunrise($date, $geo->copy()->setHorizonElevationAtSunrise(10), 90, true));
		$this->assertNotSame($first, $calculator->getCachedUTCSunrise($date->copy()->addDay(), $geo, 90, true));
		$this->assertSame($first, $calculator->getCachedUTCSunrise($date, $geo, 90, true));
	}

	#[Test]
	public function changingASettingClearsTheCache(): void
	{
		$calculator = new NoaaCalculator();
		$date = Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC');
		$geo = GeoLocation::create(latitude: 40.0828, longitude: -74.2094, elevation: 20);
		$before = $calculator->getCachedUTCSunrise($date, $geo, 90, true);
		$calculator->setRefraction(0.5);

		$this->assertSame($calculator->getUTCSunrise($date, $geo, 90, true), $calculator->getCachedUTCSunrise($date, $geo, 90, true));
		$this->assertNotSame($before, $calculator->getCachedUTCSunrise($date, $geo, 90, true));
	}

	#[Test]
	#[DataProvider('calculatorProvider')]
	public function equalityIgnoresTheCache(string $class): void
	{
		$warm = new $class();
		$warm->getCachedUTCSunrise(Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC'), GeoLocation::create(latitude: 40.0828, longitude: -74.2094), 90, true);

		$this->assertTrue($warm->equals(new $class()));
		$this->assertTrue((new $class())->equals($warm));
	}

	public static function settingProvider(): array
	{
		return [
			'Meeus applyDeltaT'      => [MeeusCalculator::class, fn ($c) => $c->setApplyDeltaT(false)],
			'SPA applyDeltaT'        => [SPACalculator::class, fn ($c) => $c->setApplyDeltaT(false)],
			'SPA deltaTOverride'     => [SPACalculator::class, fn ($c) => $c->setDeltaTOverride(120)],
			'Noaa earthRadius'       => [NoaaCalculator::class, fn ($c) => $c->setEarthRadius(6000)],
			'Noaa solarRadius'       => [NoaaCalculator::class, fn ($c) => $c->setSolarRadius(0.3)],
			'Noaa apparentRadius'    => [NoaaCalculator::class, fn ($c) => $c->setUseApparentSolarRadius(false)],
		];
	}

	#[Test]
	#[DataProvider('settingProvider')]
	public function everySettingThatChangesResultsClearsTheCache(string $class, \Closure $change): void
	{
		$date = Carbon::create(2026, 3, 20, 0, 0, 0, 'UTC');
		$geo = GeoLocation::create(latitude: 40.0828, longitude: -74.2094, elevation: 500);
		$calculator = new $class();
		$calculator->getCachedUTCSunrise($date, $geo, 90, true);
		$calculator->getCachedUTCNoon($date, $geo);
		$change($calculator);
		$expected = $change(new $class());

		$this->assertSame($expected->getUTCSunrise($date, $geo, 90, true), $calculator->getCachedUTCSunrise($date, $geo, 90, true));
		$this->assertSame($expected->getUTCNoon($date, $geo), $calculator->getCachedUTCNoon($date, $geo));
	}
}
