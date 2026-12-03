<?php

/**
 * RuleTrigger.php
 * Copyright (c) 2019 james@firefly-iii.org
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

namespace FireflyIII\Models;

use FireflyIII\Support\Models\ReturnsIntegerIdTrait;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

final class RuleTrigger extends Model
{
    use ReturnsIntegerIdTrait;

    #[Override]
    protected $fillable = ['rule_id', 'trigger_type', 'trigger_value', 'order', 'active', 'stop_processing'];

    /**
     * Normalize the rule trigger’s position in execution order.
     *
     * @return Attribute Eloquent attribute that yields or stores the integer execution order.
     */
    public function order(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the rule referenced by this rule trigger.
     *
     * @return BelongsTo Inverse relationship for querying the rule referenced by this rule trigger.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }

    /**
     * Normalize the identifier of the rule that this component belongs to on this rule trigger.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the rule that this component belongs to as an integer.
     */
    public function ruleId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
            'active'          => 'boolean',
            'order'           => 'int',
            'stop_processing' => 'boolean',
        ];
    }
}
