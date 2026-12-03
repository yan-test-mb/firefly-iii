<?php

/**
 * RuleGroupRepositoryInterface.php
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

namespace FireflyIII\Repositories\RuleGroup;

use FireflyIII\Enums\UserRoleEnum;
use FireflyIII\Models\RuleGroup;
use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;

/**
 * Interface RuleGroupRepositoryInterface.
 *
 * @method setUserGroup(UserGroup $group)
 * @method getUserGroup()
 * @method getUser()
 * @method checkUserGroupAccess(UserRoleEnum $role)
 * @method setUser(null|Authenticatable|User $user)
 * @method setUserGroupById(int $userGroupId)
 */
interface RuleGroupRepositoryInterface
{
    /**
     * Make sure rule group order is correct in DB.
     *
     * @return void No value; groups with changed positions are saved.
     */
    public function correctRuleGroupOrder(): void;

    /**
     * Count rule groups belonging to the current user.
     *
     * @return int Number of user-owned rule groups, including inactive ones.
     */
    public function count(): int;

    /**
     * Delete a rule group and either move its rules or delete them.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param RuleGroup|null $moveTo Destination for rules from the deleted group, or null to delete those rules.
     *
     * @return bool True after the group is deleted and ordering is reset.
     */
    public function destroy(RuleGroup $ruleGroup, ?RuleGroup $moveTo): bool;

    /**
     * Delete everything.
     *
     * @return void No value; the user’s groups and their rules are removed.
     */
    public function destroyAll(): void;

    /**
     * Look up one of the current user’s rule groups by ID.
     *
     * @param int $ruleGroupId Primary key of the rule group to find.
     *
     * @return RuleGroup|null Matching rule group, or null when the ID is absent or not owned by the user.
     */
    public function find(int $ruleGroupId): ?RuleGroup;

    /**
     * Look up a rule group by exact title for the current user.
     *
     * @param string $title Full rule group title to match.
     *
     * @return RuleGroup|null First matching rule group, or null if none matches.
     */
    public function findByTitle(string $title): ?RuleGroup;

    /**
     * Get all rule groups.
     *
     * @return Collection<int, RuleGroup> All user-owned rule groups sorted by order.
     */
    public function get(): Collection;

    /**
     * List only the current user’s active rule groups.
     *
     * @return Collection<int, RuleGroup> Active groups sorted by order.
     */
    public function getActiveGroups(): Collection;

    /**
     * Read active rules in the supplied group in evaluation order.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\Rule> Active rules sorted by ascending order.
     */
    public function getActiveRules(RuleGroup $group): Collection;

    /**
     * Read active rules in the group that trigger when a journal is stored.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\Rule> Active rules with a store-journal user-action trigger.
     */
    public function getActiveStoreRules(RuleGroup $group): Collection;

    /**
     * Read active rules in the group that trigger when a journal is updated.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\Rule> Active rules with an update-journal user-action trigger.
     */
    public function getActiveUpdateRules(RuleGroup $group): Collection;

    /**
     * Also inactive groups.
     *
     * @param string|null $filter Optional user_action trigger value to match on included rules, or null to keep them unfiltered.
     *
     * @return Collection<int, RuleGroup> Groups in order with their loaded rules, triggers and actions; the filter does not remove groups.
     */
    public function getAllRuleGroupsWithRules(?string $filter): Collection;

    /**
     * Look up the largest rule group order for the current user.
     *
     * @return int Highest stored group order, or zero when there are no groups.
     */
    public function getHighestOrderRuleGroup(): int;

    /**
     * Load active groups with active rules and optionally filter rules by user action.
     *
     * @param string|null $filter Optional user_action trigger value to match on included rules, or null to keep them unfiltered.
     *
     * @return Collection<int, RuleGroup> Active groups in order with their active rules, triggers and actions loaded.
     */
    public function getRuleGroupsWithRules(?string $filter): Collection;

    /**
     * Load all rules assigned to the supplied group.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, \FireflyIII\Models\Rule> Group members including inactive rules.
     */
    public function getRules(RuleGroup $group): Collection;

    /**
     * Get highest possible order for a rule group.
     *
     * @return int Highest active group order, or zero if there are no active groups.
     */
    public function maxOrder(): int;

    /**
     * Renumber the user’s surviving rule groups and reset ordering within each group.
     *
     * @return bool True after the group and rule order resets complete.
     */
    public function resetOrder(): bool;

    /**
     * Renumber a group’s rules and reset action and trigger order for each one.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     *
     * @return bool True after processing the group’s rules.
     */
    public function resetRuleOrder(RuleGroup $ruleGroup): bool;

    /**
     * Search the current user’s rule groups by title substring.
     *
     * @param string $query Title substring to match, or an empty string to skip title filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, RuleGroup> Limited set of matching groups, ordered by position then title.
     */
    public function searchRuleGroup(string $query, int $limit): Collection;

    /**
     * Move an existing group and shift intervening groups.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param int $newOrder Requested display position for the rule group.
     *
     * @return void No value; display positions are persisted.
     */
    public function setOrder(RuleGroup $ruleGroup, int $newOrder): void;

    /**
     * Create a rule group for the current user and set its position if supplied.
     *
     * @param array $data Title, description, optional active flag and optional order.
     *
     * @return RuleGroup Newly persisted rule group.
     */
    public function store(array $data): RuleGroup;

    /**
     * Apply the supplied changes to an existing rule group.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param array $data Optional title, description, active flag and order changes.
     *
     * @return RuleGroup Updated rule group.
     */
    public function update(RuleGroup $ruleGroup, array $data): RuleGroup;
}
