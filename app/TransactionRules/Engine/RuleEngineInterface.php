<?php

/*
 * RuleEngineInterface.php
 * Copyright (c) 2021 james@firefly-iii.org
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

namespace FireflyIII\TransactionRules\Engine;

use FireflyIII\User;
use Illuminate\Support\Collection;

/**
 * Interface RuleEngineInterface
 */
interface RuleEngineInterface
{
    /**
     * Add operators added to each search by the rule engine.
     *
     * @param array{type: string, value: string $operator } The operator, such as a date range.
     *
     * @return void Nothing is returned.
     */
    public function addOperator(array $operator): void;

    /**
     * Find all transactions only, dont apply anything.
     *
     * @return Collection<int, array> The matching journals as arrays from the group collector, without duplicates.
     */
    public function find(): Collection;

    /**
     * Fire the rule engine.
     *
     * @return void Nothing is returned.
     */
    public function fire(): void;

    /**
     * Return the number of changed transactions from the previous "fire" action.
     *
     * @return int The number of different journals the rules were applied to.
     */
    public function getResults(): int;

    /**
     * Removes all search operators of one type.
     *
     * @param string $type The operator type to remove, such as "date_after".
     *
     * @return void Nothing is returned.
     */
    public function removeOperator(string $type): void;

    /**
     * Sets whether the rules' triggers are reloaded from the database before they are used.
     *
     * @param bool $refreshTriggers True to reload the triggers.
     *
     * @return void Nothing is returned.
     */
    public function setRefreshTriggers(bool $refreshTriggers): void;

    /**
     * Add entire rule groups for the engine to execute.
     *
     * @param Collection<int, RuleGroup> $ruleGroups The rule groups; other objects are ignored.
     *
     * @return void Nothing is returned.
     */
    public function setRuleGroups(Collection $ruleGroups): void;

    /**
     * Add rules for the engine to execute.
     *
     * @param Collection<int, Rule> $rules The rules; other objects are ignored.
     *
     * @return void Nothing is returned.
     */
    public function setRules(Collection $rules): void;

    /**
     * Sets the user whose transactions are searched, and clears the operators.
     *
     * @param User $user The owner of the rules and transactions.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;
}
