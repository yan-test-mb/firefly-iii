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
     * Returns the search words the results must not contain.
     *
     * @return string[] The plain search words that were prefixed with a minus sign, which results must not contain.
     */
    public function getExcludedWords(): array;

    /**
     * Returns the operators in the query that could not be used.
     *
     * @return array<int, array{type: string, value: string >} The operators in the query that are unknown or could not be applied, each with its type and value.
     */
    public function getInvalidOperators(): array;

    /**
     * Returns the search operators of the parsed query.
     *
     * @return Collection<int, array{type: string, value: string, prohibited?: bool >} The operators found in the query; the same list getOperators() returns.
     */
    public function getModifiers(): Collection;

    /**
     * Returns the search operators of the parsed query.
     *
     * @return Collection<int, array{type: string, value: string, prohibited?: bool >} The search operators that were applied, each with its root operator type, value and whether it was negated.
     */
    public function getOperators(): Collection;

    /**
     * Returns the plain search words of the parsed query.
     *
     * @return string[] The plain search words (not operators) that results must contain in their description.
     */
    public function getWords(): array;

    /**
     * Returns the plain search words of the parsed query as one string.
     *
     * @return string The plain search words joined by spaces.
     */
    public function getWordsAsString(): string;

    /**
     * Would tell whether the query has modifiers; not implemented.
     *
     * @return bool Never returns; this method is not implemented and always throws a FireflyException.
     */
    public function hasModifiers(): bool;

    /**
     * Parses a search query and applies its words and operators to the transaction collector.
     *
     * @param string $query The search query typed by the user, such as "groceries amount_more:10 -tag:holiday".
     *
     * @return void Nothing is returned.
     */
    public function parseQuery(string $query): void;

    /**
     * Returns how long the search has taken so far.
     *
     * @return float The number of seconds since the search object was created.
     */
    public function searchTime(): float;

    /**
     * Runs the search and returns the matching transactions.
     *
     * @return LengthAwarePaginator The transaction groups that match the parsed query, one page at a time; an empty page when the query has no words, operators or tags.
     */
    public function searchTransactions(): LengthAwarePaginator;

    /**
     * Accepts a reference date for date operators; the date is currently ignored.
     *
     * @param Carbon $date The reference date; not used.
     *
     * @return void Nothing is returned.
     */
    public function setDate(Carbon $date): void;

    /**
     * Sets how many transaction groups are returned per page.
     *
     * @param int $limit The number of results per page.
     *
     * @return void Nothing is returned.
     */
    public function setLimit(int $limit): void;

    /**
     * Sets which page of results is returned.
     *
     * @param int $page The page number, starting at 1.
     *
     * @return void Nothing is returned.
     */
    public function setPage(int $page): void;

    /**
     * Sets the user whose transactions, accounts, budgets, categories, bills and tags are searched.
     *
     * @param User $user The user whose data is searched.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;
}
