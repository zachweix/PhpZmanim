# Changelog

## 4.1.0

Brings PhpZmanim in line with KosherJava master as of 2026-12-24 (commit `4f3348b`).

### Added

- `GeoLocation` horizon elevation: `setHorizonElevationAtSunrise()` / `setHorizonElevationAtSunset()` (and their getters), two new optional trailing arguments on the constructor and `create()`, and `getSunriseElevation()` / `getSunsetElevation()`. Every elevation-adjusted sunrise and sunset uses the observer's height above that horizon. This always includes `getSunrise()` and `getSunset()`, and includes the zmanim built on them when `setUseElevation(true)` is on. Both default to sea level, so existing results don't change.
- Calculators cache their sunrise, sunset, noon and midnight results (`getCachedUTCSunrise()`, `getCachedUTCSunset()`, `getCachedUTCNoon()`, `getCachedUTCMidnight()`). Turn it off by passing the `Zman` a calculator with `setUseResultCache(false)`. `equals()` ignores the cache and this setting.
- Purim Meshulash: `YomTov::PURIM_MESHULASH` (value 38) and `isPurimMeshulash()`, for the Sunday after Shushan Purim falls on Shabbos.
- The Hebrew formatter writes numbers up to 999,999, so dates with five-digit Jewish years format.

### Changed

- **`Zman::isAssurBemelacha()` can now throw a `RuntimeException`.** When the date needs a time that can't be calculated at the location (sunset on erev Shabbos or Yom Tov, or tzais on Shabbos or Yom Tov, as in the polar regions), it throws instead of returning an answer based on a missing time. `$tzais` is now nullable.
- `getYomTov()` returns `YomTov::PURIM_MESHULASH` instead of `YomTov::NONE` on Purim Meshulash, so `isYomTov()` is now `true` that day, in every location. `isPurim()` is still `false`. In a walled city (`setIsMukafChoma(true)`), tachanun is no longer recited that day.
- Converting between Jewish and Gregorian dates is much faster, using [Ben Joffe's algorithm](https://www.benjoffe.com/fast-hebrew-date) as KosherJava now does. Results are the same. See [THIRD_PARTY_LICENSES.md](THIRD_PARTY_LICENSES.md) for its license.
- `getCandleLighting()` and `getBainHashmashosYereim18Minutes()`, `getBainHashmashosYereim16Point875Minutes()` and `getBainHashmashosYereim13Point5Minutes()` return `getPlagHaminchaGRA()` when they would otherwise be earlier than plag hamincha.
- These zmanim return `null` on very short polar days instead of a time outside the day: `getSofZmanShma3HoursBeforeChatzos()`, `getSofZmanTfila2HoursBeforeChatzos()`, `getFixedLocalChatzosHayom()`, `getMinchaGedola30Minutes()`, `getMinchaGedolaGRAFixedLocalChatzos30Minutes()`, `getMinchaKetanaAhavatShalom()`, `getPlagAhavatShalom()`, `getMinchaKetanaAteretTorah()` and `getPlagHaminchaAteretTorah()`. Because `getFixedLocalChatzosHayom()` can now be `null`, so can `getSofZmanShmaMGA18DegreesToFixedLocalChatzos()`, `getSofZmanShmaMGA16Point1DegreesToFixedLocalChatzos()`, `getSofZmanShmaMGA90MinutesToFixedLocalChatzos()`, `getSofZmanShmaMGA72MinutesToFixedLocalChatzos()`, `getSofZmanShmaGRASunriseToFixedLocalChatzos()`, `getSofZmanTfilaGRASunriseToFixedLocalChatzos()`, `getMinchaKetanaGRAFixedLocalChatzosToSunset()` and `getPlagHaminchaGRAFixedLocalChatzosToSunset()`.
- `getMinchaGedolaGreaterThan30()` returns the given time when the 30-minute zman is `null`, rather than `null`. `getMinchaGedolaAhavatShalom()` now goes through it.
- `SPACalculator` returns `NAN` straight away for a non-finite zenith (or a setting that makes one) instead of searching.
- `SunTimesCalculator::getSolarElevation()` accepts `null`, so the polar Teshuvos Vehanhagos zmanim throw its `BadMethodCallException` instead of a `TypeError`.
- `SPACalculator` follows the NREL algorithm more closely: the full nutation series, current ΔT estimates for every era, and an exact search when the sun only just reaches (or only just misses) a zenith. Most sunrise and sunset times move by less than 25 ms. Dates far from the present move more because of the new ΔT estimates (about a quarter of a second in 2100). Where the sun only just reaches (or only just misses) a zenith, a few zmanim change between `null` and a time; for example, 18° tzais in London on 22 May 2026 is now `null`, as it is with `NoaaCalculator`.
- `NoaaCalculator` and `MeeusCalculator` check from solar midnight before reporting that the sun never reaches a zenith, so zmanim where the sun only just reaches the zenith, which used to be `null`, are now calculated. This covers the start and end of polar day and night, and also twilight zmanim at mid latitudes near the summer solstice (for example, 16.1° alos in London on 3 June 2024).

### Fixed

- Sunrises and sunsets near the date line in polar regions are placed on the right date.
- The Daf Yomi Yerushalmi cycle no longer skips a daf when a cycle extension starts on Yom Kippur or Tisha B'Av (the cycle ending in 2172 lost Niddah 13).
- `setGeoLocation()`, and `setDate()` or the `Zman` constructor with a Carbon in another timezone, now switch the date to the location's timezone and keep the calendar date. Before, `getZmanMolad()` and the Kiddush Levana zmanim could be `null` or land on the wrong day.
- The Hebrew names of Shushan Purim and Shushan Purim Katan had their words in the wrong order.
- Moladim before the Gregorian year 1 get the right Gregorian date. For example, `new JewishDate(28391472360)`, the molad of Tishrei 3000, gave the invalid date `-760-1--129` and is now 24 August of the year -761.
- The molad of Teves 3761, on 12 December of year 0, now has the right Gregorian date and day of the week. `subDays()` into the BC era throws an `InvalidArgumentException`.
