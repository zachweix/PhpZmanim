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

namespace PhpZmanim\Zman;

use Carbon\Carbon;
use PhpZmanim\JewishDate;
use PhpZmanim\Zman;
use RuntimeException;

/**
 * @property Carbon $date;
 * @property GeoLocation $geoLocation;
 * @property AstronomicalCalculator $astronomicalCalculator;
 * @property bool $useElevation;
 * @property int $candleLightingOffset;
 * @property bool $useAstronomicalChatzos;
 * @property bool $useAstronomicalChatzosForOtherZmanim;
 * @property float $ateretTorahSunsetOffset;
 */
trait Melacha
{
	// The following are from ZmanimCalendar

	public function getCandleLighting(): Carbon|null
	{
		$candleLighting = $this->getTimeOffset($this->getSeaLevelSunset(), -$this->candleLightingOffset * Zman::MINUTE_MILLIS);

		return $this->getPlagHaminchaGRAIfBeforePlagHaminchaGRA($candleLighting);
	}

	public function isAssurBemelacha(Carbon $currentTime, ?Carbon $tzais, bool $inIsrael): bool
	{
		$jewishDate = new JewishDate();
		$jewishDate->setGregorianDate($this->date->year, $this->date->month, $this->date->day);
		$jewishDate->setInIsrael($inIsrael);

		$needsSunset = $jewishDate->hasCandleLighting();
		$needsTzais = $jewishDate->isAssurBemelacha();
		$sunset = $needsSunset ? $this->getElevationAdjustedSunset() : null;

		$noSunset = $needsSunset && is_null($sunset);
		$noTzais = $needsTzais && is_null($tzais);
		if ($noSunset || ($noTzais && (is_null($sunset) || $currentTime->lt($sunset)))) {
			$missing = $noSunset && $noTzais ? 'Sunset and tzais' : ($noSunset ? 'Sunset' : 'Tzais');
			throw new RuntimeException($missing . " can't be determined for " . $this->date->toDateString()
				. " at this location; whether melacha is prohibited can't be determined");
		}

		if ($needsSunset && $currentTime->gte($sunset)) {
			return true;
		}

		return $needsTzais && $currentTime->lte($tzais);
	}
}