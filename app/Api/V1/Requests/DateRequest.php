<?php

/*
 * Copyright (c) 2025 https://github.com/ctrl-f5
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
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace FireflyIII\Api\V1\Requests;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;

final class DateRequest extends ApiRequest
{
    /**
     * Restrict the requested date to the supported calendar range.
     *
     * @return array Date field rules, including whether it is required by the request configuration.
     */
    public function rules(): array
    {
        return ['date' => 'date|after:1970-01-02|before:2038-01-17|'.$this->required];
    }

    /**
     * Store the date as an end-of-day attribute and reject dates outside an available range.
     *
     * @param Validator $validator Validator that receives a date error when the parsed date falls outside the start and end attributes.
     *
     * @return void No value; a hook adds any range error and updates the date attribute.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (count($validator->failed()) > 0) {
                return;
            }
            $date  = $this->getCarbonDate('date')?->endOfDay();

            // if we also have a range, date must be in that range
            $start = $this->attributes->get('start');
            $end   = $this->attributes->get('end');
            if ($date instanceof Carbon && $start instanceof Carbon && $end instanceof Carbon && !$date->between($start, $end)) {
                $validator->errors()->add('date', (string) trans('validation.between_date'));
            }

            $this->attributes->set('date', $date);
        });
    }
}
