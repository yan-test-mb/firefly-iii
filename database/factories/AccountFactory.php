<?php

/*
 * AccountFactory.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace Database\Factories;

use FireflyIII\Enums\AccountTypeEnum;
use FireflyIII\Models\AccountType;
use Illuminate\Database\Eloquent\Factories\Factory;

final class AccountFactory extends Factory
{
    /**
     * Returns the default fields of a test account.
     *
     * @return array{name: string, active: bool } A random name and active set to true.
     */
    #[\Override]
    public function definition(): array
    {
        return ['name' => fake()->name(), 'active' => true];
    }

    /**
     * Gives the test account the account type of the given kind.
     *
     * @param AccountTypeEnum $type The account type, such as asset or expense.
     *
     * @return static The factory, for chaining.
     */
    public function withType(AccountTypeEnum $type): static
    {
        return $this->for(AccountType::query()->where('type', $type->value)->first());
    }
}
