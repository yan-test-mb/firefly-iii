<?php

/**
 * RuleRepositoryInterface.php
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

namespace FireflyIII\Repositories\Rule;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\Rule;
use FireflyIII\Models\RuleAction;
use FireflyIII\Models\RuleGroup;
use FireflyIII\Models\RuleTrigger;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface RuleRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface RuleRepositoryInterface
{
    /**
     * Count.
     *
     * @return int The resulting int.
     */
    public function count(): int;

    /**
     * Destroy.
     *
     * @param Rule $rule Rule.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(Rule $rule): bool;

    /**
     * Duplicate.
     *
     * @param Rule $rule Rule.
     *
     * @return Rule The resulting Rule.
     */
    public function duplicate(Rule $rule): Rule;

    /**
     * Find.
     *
     * @param int $ruleId Rule ID.
     *
     * @return Rule|null The resulting Rule, or null when there is none.
     */
    public function find(int $ruleId): ?Rule;

    /**
     * Get all the users rules.
     *
     * @return Collection The Collection all.
     */
    public function getAll(): Collection;

    /**
     * Get first rule group.
     *
     * @return RuleGroup The first rule group.
     */
    public function getFirstRuleGroup(): RuleGroup;

    /**
     * Get highest order in rule group.
     *
     * @param RuleGroup $ruleGroup Rule group.
     *
     * @return int The highest order in rule group.
     */
    public function getHighestOrderInRuleGroup(RuleGroup $ruleGroup): int;

    /**
     * Get primary trigger.
     *
     * @param Rule $rule Rule.
     *
     * @return string The primary trigger.
     */
    public function getPrimaryTrigger(Rule $rule): string;

    /**
     * Get rule actions.
     *
     * @param Rule $rule Rule.
     *
     * @return Collection The rule actions.
     */
    public function getRuleActions(Rule $rule): Collection;

    /**
     * Get rule triggers.
     *
     * @param Rule $rule Rule.
     *
     * @return Collection The rule triggers.
     */
    public function getRuleTriggers(Rule $rule): Collection;

    /**
     * Return search query for rule.
     *
     * @param Rule $rule Rule.
     *
     * @return string The search query.
     */
    public function getSearchQuery(Rule $rule): string;

    /**
     * Get all the users rules that trigger on storage.
     *
     * @return Collection The store rules.
     */
    public function getStoreRules(): Collection;

    /**
     * Get all the users rules that trigger on update.
     *
     * @return Collection The update rules.
     */
    public function getUpdateRules(): Collection;

    /**
     * Max order.
     *
     * @param RuleGroup $ruleGroup Rule group.
     *
     * @return int The resulting int.
     */
    public function maxOrder(RuleGroup $ruleGroup): int;

    /**
     * Move rule.
     *
     * @param Rule $rule Rule.
     * @param RuleGroup $ruleGroup Rule group.
     * @param int $order Order.
     *
     * @return Rule The resulting Rule.
     */
    public function moveRule(Rule $rule, RuleGroup $ruleGroup, int $order): Rule;

    /**
     * Reset rule order.
     *
     * @param RuleGroup $ruleGroup Rule group.
     *
     * @return bool True on success, false otherwise.
     */
    public function resetRuleOrder(RuleGroup $ruleGroup): bool;

    /**
     * Search rule.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The rule.
     */
    public function searchRule(string $query, int $limit): Collection;

    /**
     * Set order.
     *
     * @param Rule $rule Rule.
     * @param int $newOrder New order.
     *
     * @return void Nothing is returned.
     */
    public function setOrder(Rule $rule, int $newOrder): void;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return Rule The resulting Rule.
     */
    public function store(array $data): Rule;

    /**
     * Store action.
     *
     * @param Rule $rule Rule.
     * @param array $values Values.
     *
     * @return RuleAction The resulting RuleAction.
     */
    public function storeAction(Rule $rule, array $values): RuleAction;

    /**
     * Store trigger.
     *
     * @param Rule $rule Rule.
     * @param array $values Values.
     *
     * @return RuleTrigger The resulting RuleTrigger.
     */
    public function storeTrigger(Rule $rule, array $values): RuleTrigger;

    /**
     * Update.
     *
     * @param Rule $rule Rule.
     * @param array $data Data.
     *
     * @return Rule The resulting Rule.
     */
    public function update(Rule $rule, array $data): Rule;
}
