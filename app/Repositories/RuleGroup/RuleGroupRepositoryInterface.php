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
     * @return void Nothing is returned.
     */
    public function correctRuleGroupOrder(): void;

    /**
     * Count.
     *
     * @return int The resulting int.
     */
    public function count(): int;

    /**
     * Destroy.
     *
     * @param RuleGroup $ruleGroup Rule group.
     * @param RuleGroup|null $moveTo Move to.
     *
     * @return bool True on success, false otherwise.
     */
    public function destroy(RuleGroup $ruleGroup, ?RuleGroup $moveTo): bool;

    /**
     * Delete everything.
     *
     * @return void Nothing is returned.
     */
    public function destroyAll(): void;

    /**
     * Find.
     *
     * @param int $ruleGroupId Rule group ID.
     *
     * @return RuleGroup|null The resulting RuleGroup, or null when there is none.
     */
    public function find(int $ruleGroupId): ?RuleGroup;

    /**
     * Find by title.
     *
     * @param string $title Title.
     *
     * @return RuleGroup|null The RuleGroup by title, or null when there is none.
     */
    public function findByTitle(string $title): ?RuleGroup;

    /**
     * Get all rule groups.
     *
     * @return Collection The resulting Collection.
     */
    public function get(): Collection;

    /**
     * Get active groups.
     *
     * @return Collection The active groups.
     */
    public function getActiveGroups(): Collection;

    /**
     * Get active rules.
     *
     * @param RuleGroup $group Group.
     *
     * @return Collection The active rules.
     */
    public function getActiveRules(RuleGroup $group): Collection;

    /**
     * Get active store rules.
     *
     * @param RuleGroup $group Group.
     *
     * @return Collection The active store rules.
     */
    public function getActiveStoreRules(RuleGroup $group): Collection;

    /**
     * Get active update rules.
     *
     * @param RuleGroup $group Group.
     *
     * @return Collection The active update rules.
     */
    public function getActiveUpdateRules(RuleGroup $group): Collection;

    /**
     * Also inactive groups.
     *
     * @param string|null $filter Filter.
     *
     * @return Collection The Collection all rule groups with rules.
     */
    public function getAllRuleGroupsWithRules(?string $filter): Collection;

    /**
     * Get highest order rule group.
     *
     * @return int The highest order rule group.
     */
    public function getHighestOrderRuleGroup(): int;

    /**
     * Get rule groups with rules.
     *
     * @param string|null $filter Filter.
     *
     * @return Collection The rule groups with rules.
     */
    public function getRuleGroupsWithRules(?string $filter): Collection;

    /**
     * Get rules.
     *
     * @param RuleGroup $group Group.
     *
     * @return Collection The rules.
     */
    public function getRules(RuleGroup $group): Collection;

    /**
     * Get highest possible order for a rule group.
     *
     * @return int The resulting int.
     */
    public function maxOrder(): int;

    /**
     * Reset order.
     *
     * @return bool True on success, false otherwise.
     */
    public function resetOrder(): bool;

    /**
     * Reset rule order.
     *
     * @param RuleGroup $ruleGroup Rule group.
     *
     * @return bool True on success, false otherwise.
     */
    public function resetRuleOrder(RuleGroup $ruleGroup): bool;

    /**
     * Search rule group.
     *
     * @param string $query Query.
     * @param int $limit Limit.
     *
     * @return Collection The rule group.
     */
    public function searchRuleGroup(string $query, int $limit): Collection;

    /**
     * Set order.
     *
     * @param RuleGroup $ruleGroup Rule group.
     * @param int $newOrder New order.
     *
     * @return void Nothing is returned.
     */
    public function setOrder(RuleGroup $ruleGroup, int $newOrder): void;

    /**
     * Store.
     *
     * @param array $data Data.
     *
     * @return RuleGroup The resulting RuleGroup.
     */
    public function store(array $data): RuleGroup;

    /**
     * Update.
     *
     * @param RuleGroup $ruleGroup Rule group.
     * @param array $data Data.
     *
     * @return RuleGroup The resulting RuleGroup.
     */
    public function update(RuleGroup $ruleGroup, array $data): RuleGroup;
}
