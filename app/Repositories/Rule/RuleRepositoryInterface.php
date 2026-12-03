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
     * Count all rules belonging to the current user.
     *
     * @return int Number of user-owned rules, including inactive ones.
     */
    public function count(): int;

    /**
     * Delete the rule and its triggers and actions.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return bool True after the rule and child records are deleted.
     */
    public function destroy(Rule $rule): bool;

    /**
     * Create a copy of the rule and its triggers and actions.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return Rule New rule record, separate from the original.
     */
    public function duplicate(Rule $rule): Rule;

    /**
     * Look up a rule in the current user’s rules by ID.
     *
     * @param int $ruleId Primary key of the rule to retrieve.
     *
     * @return Rule|null Matching rule, or null if not found.
     */
    public function find(int $ruleId): ?Rule;

    /**
     * Get all the users rules.
     *
     * @return Collection<int, Rule> User-owned rules including inactive rules, with group, trigger and action relations loaded.
     */
    public function getAll(): Collection;

    /**
     * Find the user’s first rule group.
     *
     * @return RuleGroup The first rule group; absence is reported as an exception, not null.
     */
    public function getFirstRuleGroup(): RuleGroup;

    /**
     * Read the largest rule position in the selected group.
     *
     * @param RuleGroup $ruleGroup Group whose rules are affected or whose order is queried.
     *
     * @return int Highest stored rule order, or zero when the group has no rules.
     */
    public function getHighestOrderInRuleGroup(RuleGroup $ruleGroup): int;

    /**
     * Read the user action that activates the rule.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return string Stored user-action trigger value, such as store-journal or update-journal.
     */
    public function getPrimaryTrigger(Rule $rule): string;

    /**
     * Load the rule’s actions in execution order.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return Collection<int, RuleAction> Action records sorted by ascending order.
     */
    public function getRuleActions(Rule $rule): Collection;

    /**
     * Load the rule’s triggers in evaluation order.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return Collection<int, RuleTrigger> Trigger records sorted by ascending order.
     */
    public function getRuleTriggers(Rule $rule): Collection;

    /**
     * Return search query for rule.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     *
     * @return string Space-separated transaction search expression.
     */
    public function getSearchQuery(Rule $rule): string;

    /**
     * Get all the users rules that trigger on storage.
     *
     * @return Collection<int, Rule> Matching rules in group order and then rule order.
     */
    public function getStoreRules(): Collection;

    /**
     * Get all the users rules that trigger on update.
     *
     * @return Collection<int, Rule> Matching rules in group order and then rule order.
     */
    public function getUpdateRules(): Collection;

    /**
     * Read the largest ordering value among a group’s rules.
     *
     * @param RuleGroup $ruleGroup Group whose rules are affected or whose order is queried.
     *
     * @return int Maximum rule order, or zero for an empty group.
     */
    public function maxOrder(RuleGroup $ruleGroup): int;

    /**
     * Assign the rule to a group and place it at the requested position.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     * @param RuleGroup $ruleGroup Group whose rules are affected or whose order is queried.
     * @param int $order Requested position within the target group.
     *
     * @return Rule Saved rule in the target group and position.
     */
    public function moveRule(Rule $rule, RuleGroup $ruleGroup, int $order): Rule;

    /**
     * Renumber rules in the group consecutively.
     *
     * @param RuleGroup $ruleGroup Group whose rules are affected or whose order is queried.
     *
     * @return bool True after saving the adjusted rule positions.
     */
    public function resetRuleOrder(RuleGroup $ruleGroup): bool;

    /**
     * Search the current user’s rules by title substring.
     *
     * @param string $query Substring of the rule title, or an empty string to leave titles unfiltered.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, Rule> Limited set of rules with ID, title, description and active status selected.
     */
    public function searchRule(string $query, int $limit): Collection;

    /**
     * Move the rule within its group and shift intervening rules.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     * @param int $newOrder Requested display order for the rule within its group.
     *
     * @return void No value; changed positions are saved.
     */
    public function setOrder(Rule $rule, int $newOrder): void;

    /**
     * Create a rule, resolve its group, and save its triggers and actions.
     *
     * @param array $data Group ID or title, rule fields, activation trigger, trigger and action lists, and optional order.
     *
     * @return Rule Newly persisted rule with the selected group and the supplied configuration.
     */
    public function store(array $data): Rule;

    /**
     * Append a configured action record to the rule.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     * @param array $values Action type, optional value, order, active flag and stop_processing flag.
     *
     * @return RuleAction Persisted action for the rule.
     */
    public function storeAction(Rule $rule, array $values): RuleAction;

    /**
     * Append a configured trigger record to the rule.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     * @param array $values Trigger type, optional value, order, active flag and stop_processing flag.
     *
     * @return RuleTrigger Persisted trigger for the rule.
     */
    public function storeTrigger(Rule $rule, array $values): RuleTrigger;

    /**
     * Update rule settings, order or group, and replace supplied triggers and actions.
     *
     * @param Rule $rule Rule whose configuration or related records are being accessed.
     * @param array $data Rule field changes and optional target group, order, activation trigger, triggers or actions.
     *
     * @return Rule Updated rule record.
     */
    public function update(Rule $rule, array $data): Rule;
}
