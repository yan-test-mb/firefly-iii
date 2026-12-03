<?php

/*
 * SeparateTimezoneCaster.php
 * Copyright (c) 2025 james@firefly-iii.org.
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Casts;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Class SeparateTimezoneCaster
 *
 * Checks if the object has a separate _tz value. If it does, it will use that timezone to parse the date.
 * If it is NULL, it will use the system's timezone.
 *
 * At some point a user's database consists entirely of UTC dates, and we won't need this anymore. However,
 * the completeness of this migration is not yet guaranteed.
 */
final class SeparateTimezoneCaster implements CastsAttributes
{
    /**
     * Read a stored date using its companion timezone and convert it to the application's timezone.
     *
     * @param array<string, mixed> $attributes
     *     Raw model attributes, including the date's companion timezone when present.
     *
     * @param Model $model Eloquent model being hydrated; the cast does not read from the model directly.
     * @param string $key Name of the date attribute, used to look up the corresponding _tz field.
     * @param mixed $value Raw date value, or an empty string or null for an unset date.
     *
     * @return Carbon|null Date in the application timezone, or null when the raw value is empty or null.
     */
    #[Override]
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        if ('' === $value || null === $value) {
            return null;
        }
        $timeZone = $attributes[sprintf('%s_tz', $key)] ?? config('app.timezone');

        return Carbon::parse($value, $timeZone)->setTimezone(config('app.timezone'));

        // Log::debug(sprintf('SeparateTimezoneCaster: %s.%s = %s', str_replace('FireflyIII\\Models\\','',get_class($model)), $key, $result->toAtomString()));
    }

    /**
     * Pass a date through unchanged when Eloquent writes the cast attribute.
     *
     * Prepare the given value for storage.
     *
     * @param array<string, mixed> $attributes
     *     Current raw model attributes; they do not affect the write.
     *
     * @param Model $model Eloquent model being assigned the date; not inspected by this cast.
     * @param string $key Name of the date attribute being written; not used for conversion.
     * @param mixed $value Value assigned to the attribute.
     *
     * @return mixed Same value supplied for storage, with no timezone conversion.
     */
    #[Override]
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }
}
