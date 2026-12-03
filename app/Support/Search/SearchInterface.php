<?php

/**
 * SearchInterface.php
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

namespace FireflyIII\Support\Search;

use Carbon\Carbon;
use FireflyIII\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Interface SearchInterface.
 */
interface SearchInterface
{
    /**
     * Get excluded words.
     *
     * @return array The excluded words.
     */
    public function getExcludedWords(): array;

    /**
     * Get invalid operators.
     *
     * @return array The invalid operators.
     */
    public function getInvalidOperators(): array;

    /**
     * Get modifiers.
     *
     * @return Collection The modifiers.
     */
    public function getModifiers(): Collection;

    /**
     * Get operators.
     *
     * @return Collection The operators.
     */
    public function getOperators(): Collection;

    /**
     * Get words.
     *
     * @return array The words.
     */
    public function getWords(): array;

    /**
     * Get words as string.
     *
     * @return string The words as string.
     */
    public function getWordsAsString(): string;

    /**
     * Has modifiers.
     *
     * @return bool True if "has modifiers" applies, false otherwise.
     */
    public function hasModifiers(): bool;

    /**
     * Parse query.
     *
     * @param string $query Query.
     *
     * @return void Nothing is returned.
     */
    public function parseQuery(string $query): void;

    /**
     * Search time.
     *
     * @return float The time.
     */
    public function searchTime(): float;

    /**
     * Search transactions.
     *
     * @return LengthAwarePaginator The transactions.
     */
    public function searchTransactions(): LengthAwarePaginator;

    /**
     * Set date.
     *
     * @param Carbon $date Date.
     *
     * @return void Nothing is returned.
     */
    public function setDate(Carbon $date): void;

    /**
     * Set limit.
     *
     * @param int $limit Limit.
     *
     * @return void Nothing is returned.
     */
    public function setLimit(int $limit): void;

    /**
     * Set page.
     *
     * @param int $page Page.
     *
     * @return void Nothing is returned.
     */
    public function setPage(int $page): void;

    /**
     * Set user.
     *
     * @param User $user User.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;
}
