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
     * @param array $operator Operator.
     *
     * @return void Nothing is returned.
     */
    public function addOperator(array $operator): void;

    /**
     * Find all transactions only, dont apply anything.
     *
     * @return Collection The resulting Collection.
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
     * @return int The results.
     */
    public function getResults(): int;

    /**
     * Remove operator.
     *
     * @param string $type Type.
     *
     * @return void Nothing is returned.
     */
    public function removeOperator(string $type): void;

    /**
     * Set refresh triggers.
     *
     * @param bool $refreshTriggers Refresh triggers.
     *
     * @return void Nothing is returned.
     */
    public function setRefreshTriggers(bool $refreshTriggers): void;

    /**
     * Add entire rule groups for the engine to execute.
     *
     * @param Collection $ruleGroups Rule groups.
     *
     * @return void Nothing is returned.
     */
    public function setRuleGroups(Collection $ruleGroups): void;

    /**
     * Add rules for the engine to execute.
     *
     * @param Collection $rules Rules.
     *
     * @return void Nothing is returned.
     */
    public function setRules(Collection $rules): void;

    /**
     * Set user.
     *
     * @param User $user User.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;
}
