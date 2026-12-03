<?php

/*
 * AuditLogEntry.php
 * Copyright (c) 2022 james@firefly-iii.org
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
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

final class AuditLogEntry extends Model
{
    use ReturnsIntegerIdTrait;
    use SoftDeletes;

    /**
     * Define the link to the model whose change this entry records.
     *
     * @return MorphTo Polymorphic inverse relationship for querying the model whose change this entry records.
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Normalize the identifier of the model changed in the audit entry on this audit entry.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the model changed in the audit entry as an integer.
     */
    public function auditableId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    /**
     * Define the link to the model recorded as the actor that made the change.
     *
     * @return MorphTo Polymorphic inverse relationship for querying the model recorded as the actor that made the change.
     */
    public function changer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Normalize the identifier of the actor associated with the audit entry on this audit entry.
     *
     * @return Attribute Eloquent attribute that yields or stores the ID of the actor associated with the audit entry as an integer.
     */
    public function changerId(): Attribute
    {
        return Attribute::make(get: static fn ($value): int => (int) $value);
    }

    #[Override]
    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime', 'updated_at' => 'datetime', 'deleted_at' => 'datetime'];
    }
}
