<?php

/**
 * RuleGroupRepository.php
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

use Exception;
use FireflyIII\Models\Rule;
use FireflyIII\Models\RuleAction;
use FireflyIII\Models\RuleGroup;
use FireflyIII\Models\RuleTrigger;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class RuleGroupRepository.
 */
final class RuleGroupRepository implements RuleGroupRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Correct gaps or inconsistencies in the ordering of the user’s rule groups.
     *
     * @return void No value; groups with changed positions are saved.
     */
    #[Override]
    public function correctRuleGroupOrder(): void
    {
        $set   = $this->user->ruleGroups()
            ->orderBy('order', 'ASC')
            ->orderBy('active', 'DESC')
            ->orderBy('title', 'ASC')
            ->get(['rule_groups.id'])
        ;
        $index = 1;

        /** @var RuleGroup $ruleGroup */
        foreach ($set as $ruleGroup) {
            if ($ruleGroup->order !== $index) {
                $ruleGroup->order = $index;
                $ruleGroup->save();
            }
            ++$index;
        }
    }

    /**
     * Count rule groups belonging to the current user.
     *
     * @return int Number of user-owned rule groups, including inactive ones.
     */
    #[Override]
    public function count(): int
    {
        return $this->user->ruleGroups()->count();
    }

    /**
     * Delete a rule group and either move its rules or delete them.
     *
     * @throws Exception
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param RuleGroup|null $moveTo Destination for rules from the deleted group, or null to delete those rules.
     *
     * @return bool True after the group is deleted and ordering is reset.
     */
    #[Override]
    public function destroy(RuleGroup $ruleGroup, ?RuleGroup $moveTo): bool
    {
        /** @var Rule $rule */
        foreach ($ruleGroup->rules as $rule) {
            if (!$moveTo instanceof RuleGroup) {
                $rule->delete();

                continue;
            }
            // move
            $rule->ruleGroup()->associate($moveTo);
            $rule->save();
        }

        $ruleGroup->delete();

        $this->resetOrder();
        if ($moveTo instanceof RuleGroup) {
            $this->resetRuleOrder($moveTo);
        }

        return true;
    }

    /**
     * Delete all of the current user’s rule groups and their rules.
     *
     * @return void No value; the user’s groups and their rules are removed.
     */
    #[Override]
    public function destroyAll(): void
    {
        Log::channel('audit')->info('Delete all rule groups through destroyAll');
        $groups = $this->get();

        /** @var RuleGroup $group */
        foreach ($groups as $group) {
            $group->rules()->delete();
            $group->delete();
        }
    }

    /**
     * Look up one of the current user’s rule groups by ID.
     *
     * @param int $ruleGroupId Primary key of the rule group to find.
     *
     * @return RuleGroup|null Matching rule group, or null when the ID is absent or not owned by the user.
     */
    #[Override]
    public function find(int $ruleGroupId): ?RuleGroup
    {
        /** @var null|RuleGroup */
        return $this->user->ruleGroups()->find($ruleGroupId);
    }

    /**
     * Look up a rule group by exact title for the current user.
     *
     * @param string $title Full rule group title to match.
     *
     * @return RuleGroup|null First matching rule group, or null if none matches.
     */
    #[Override]
    public function findByTitle(string $title): ?RuleGroup
    {
        /** @var null|RuleGroup */
        return $this->user->ruleGroups()->where('title', $title)->first();
    }

    /**
     * List the current user’s rule groups in display order.
     *
     * @return Collection<int, RuleGroup> All user-owned rule groups sorted by order.
     */
    #[Override]
    public function get(): Collection
    {
        return $this->user->ruleGroups()->orderBy('order', 'ASC')->get();
    }

    /**
     * List only the current user’s active rule groups.
     *
     * @return Collection<int, RuleGroup> Active groups sorted by order.
     */
    #[Override]
    public function getActiveGroups(): Collection
    {
        return $this->user->ruleGroups()
            ->with(['rules'])
            ->where('rule_groups.active', true)
            ->orderBy('order', 'ASC')
            ->get(['rule_groups.*'])
        ;
    }

    /**
     * Read active rules in the supplied group in evaluation order.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, Rule> Active rules sorted by ascending order.
     */
    #[Override]
    public function getActiveRules(RuleGroup $group): Collection
    {
        return $group->rules()->where('rules.active', true)->orderBy('rules.order', 'ASC')->get(['rules.*']);
    }

    /**
     * Read active rules in the group that trigger when a journal is stored.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, Rule> Active rules with a store-journal user-action trigger.
     */
    #[Override]
    public function getActiveStoreRules(RuleGroup $group): Collection
    {
        return $group
            ->rules()
            ->orderBy('rules.order', 'ASC')
            ->leftJoin('rule_triggers', 'rules.id', '=', 'rule_triggers.rule_id')
            ->where('rule_triggers.trigger_type', 'user_action')
            ->where('rule_triggers.trigger_value', 'store-journal')
            ->where('rules.active', true)
            ->get(['rules.*'])
        ;
    }

    /**
     * Read active rules in the group that trigger when a journal is updated.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, Rule> Active rules with an update-journal user-action trigger.
     */
    #[Override]
    public function getActiveUpdateRules(RuleGroup $group): Collection
    {
        return $group
            ->rules()
            ->leftJoin('rule_triggers', 'rules.id', '=', 'rule_triggers.rule_id')
            ->where('rule_triggers.trigger_type', 'user_action')
            ->where('rule_triggers.trigger_value', 'update-journal')
            ->where('rules.active', true)
            ->get(['rules.*'])
        ;
    }

    /**
     * Load groups with their rules, including inactive entries, and optionally filter rules by user action.
     *
     * @param string|null $filter Optional user_action trigger value to match on included rules, or null to keep them unfiltered.
     *
     * @return Collection<int, RuleGroup> Groups in order with their loaded rules, triggers and actions; the filter does not remove groups.
     */
    #[Override]
    public function getAllRuleGroupsWithRules(?string $filter): Collection
    {
        $groups = $this->user->ruleGroups()
            ->orderBy('order', 'ASC')
            ->with([
                'rules'              => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');

                    // $query->where('rules.active', true);
                },
                'rules.ruleTriggers' => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');
                },
                'rules.ruleActions'  => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');
                },
            ])
            ->get()
        ;
        if (null === $filter) {
            return $groups;
        }
        // Log::debug(sprintf('Will filter getRuleGroupsWithRules on "%s".', $filter));

        return $groups->map(static function (RuleGroup $group) use ($filter): RuleGroup {
            //            Log::debug(sprintf('Now filtering group #%d', $group->id));
            // filter the rules in the rule group:
            $group->rules = $group->rules->filter(static function (Rule $rule) use ($filter): bool {
                // Log::debug(sprintf('Now filtering rule #%d', $rule->id));
                foreach ($rule->ruleTriggers as $trigger) {
                    if ('user_action' === $trigger->trigger_type && $filter === $trigger->trigger_value) {
                        // Log::debug(sprintf('Rule #%d triggers on %s, include it in rule group #%d.', $rule->id, $filter, $group->id));

                        return true;
                    }
                }
                // Log::debug(sprintf('Rule #%d does not trigger on %s, do not include it.', $rule->id, $filter));

                return false;
            });

            return $group;
        });
    }

    /**
     * Look up the largest rule group order for the current user.
     *
     * @return int Highest stored group order, or zero when there are no groups.
     */
    #[Override]
    public function getHighestOrderRuleGroup(): int
    {
        $entry = $this->user->ruleGroups()->max('order');

        return (int) $entry;
    }

    /**
     * Load active groups with active rules and optionally filter rules by user action.
     *
     * @param string|null $filter Optional user_action trigger value to match on included rules, or null to keep them unfiltered.
     *
     * @return Collection<int, RuleGroup> Active groups in order with their active rules, triggers and actions loaded.
     */
    #[Override]
    public function getRuleGroupsWithRules(?string $filter): Collection
    {
        $groups = $this->user->ruleGroups()
            ->orderBy('order', 'ASC')
            ->where('active', true)
            ->with([
                'rules'              => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');
                    $query->where('rules.active', true);
                },
                'rules.ruleTriggers' => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');
                },
                'rules.ruleActions'  => static function (HasMany $query): void {
                    $query->orderBy('order', 'ASC');
                },
            ])
            ->get()
        ;
        if (null === $filter) {
            return $groups;
        }
        Log::debug(sprintf('Will filter getRuleGroupsWithRules on "%s".', $filter));

        return $groups->map(static function (RuleGroup $group) use ($filter): RuleGroup {
            //            Log::debug(sprintf('Now filtering group #%d', $group->id));
            // filter the rules in the rule group:
            $group->rules = $group->rules->filter(static function (Rule $rule) use ($filter): bool {
                //                Log::debug(sprintf('Now filtering rule #%d', $rule->id));
                foreach ($rule->ruleTriggers as $trigger) {
                    if ('user_action' === $trigger->trigger_type && $filter === $trigger->trigger_value) {
                        //                        Log::debug(sprintf('Rule #%d triggers on %s, include it in rule group #%d.', $rule->id, $filter, $group->id));

                        return true;
                    }
                }
                //                Log::debug(sprintf('Rule #%d does not trigger on %s, do not include it.', $rule->id, $filter));

                return false;
            });

            return $group;
        });
    }

    /**
     * Load all rules assigned to the supplied group.
     *
     * @param RuleGroup $group Rule group whose rules to retrieve.
     *
     * @return Collection<int, Rule> Group members including inactive rules.
     */
    #[Override]
    public function getRules(RuleGroup $group): Collection
    {
        return $group->rules()->get(['rules.*']);
    }

    /**
     * Find the largest order value among the current user’s active rule groups.
     *
     * @return int Highest active group order, or zero if there are no active groups.
     */
    #[Override]
    public function maxOrder(): int
    {
        return (int) $this->user->ruleGroups()->where('active', true)->max('order');
    }

    /**
     * Renumber the user’s surviving rule groups and reset ordering within each group.
     *
     * @return bool True after the group and rule order resets complete.
     */
    #[Override]
    public function resetOrder(): bool
    {
        $set   = $this->user->ruleGroups()
            ->whereNull('deleted_at')
            ->orderBy('order', 'ASC')
            ->orderBy('title', 'DESC')
            ->get()
        ;
        $count = 1;

        /** @var RuleGroup $entry */
        foreach ($set as $entry) {
            if ($entry->order !== $count) {
                $entry->order = $count;
                $entry->save();
            }

            // also update rules in group.
            $this->resetRuleOrder($entry);

            ++$count;
        }

        return true;
    }

    /**
     * Renumber a group’s rules and reset action and trigger order for each one.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     *
     * @return bool True after processing the group’s rules.
     */
    #[Override]
    public function resetRuleOrder(RuleGroup $ruleGroup): bool
    {
        $set   = $ruleGroup->rules()->orderBy('order', 'ASC')->orderBy('title', 'DESC')->orderBy('updated_at', 'DESC')->get(['rules.*']);
        $count = 1;

        /** @var Rule $entry */
        foreach ($set as $entry) {
            if ($entry->order !== $count) {
                Log::debug(sprintf('Rule #%d was on spot %d but must be on spot %d', $entry->id, $entry->order, $count));
                $entry->order = $count;
                $entry->save();
            }
            $this->resetRuleActionOrder($entry);
            $this->resetRuleTriggerOrder($entry);

            ++$count;
        }

        return true;
    }

    /**
     * Search the current user’s rule groups by title substring.
     *
     * @param string $query Title substring to match, or an empty string to skip title filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, RuleGroup> Limited set of matching groups, ordered by position then title.
     */
    #[Override]
    public function searchRuleGroup(string $query, int $limit): Collection
    {
        $search = $this->user->ruleGroups();
        if ('' !== $query) {
            $search->whereLike('rule_groups.title', sprintf('%%%s%%', $query));
        }
        $search->orderBy('rule_groups.order', 'ASC')->orderBy('rule_groups.title', 'ASC');

        return $search->take($limit)->get(['id', 'title', 'description', 'active']);
    }

    /**
     * Move an existing group and shift intervening groups.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param int $newOrder Requested display position for the rule group.
     *
     * @return void No value; display positions are persisted.
     */
    #[Override]
    public function setOrder(RuleGroup $ruleGroup, int $newOrder): void
    {
        $oldOrder         = $ruleGroup->order;

        if ($newOrder > $oldOrder) {
            $this->user->ruleGroups()
                ->where('rule_groups.order', '<=', $newOrder)
                ->where('rule_groups.order', '>', $oldOrder)
                ->where('rule_groups.id', '!=', $ruleGroup->id)
                ->decrement('order')
            ;
            $ruleGroup->order = $newOrder;
            Log::debug(sprintf('Order of group #%d ("%s") is now %d', $ruleGroup->id, $ruleGroup->title, $newOrder));
            $ruleGroup->save();

            return;
        }

        $this->user->ruleGroups()
            ->where('rule_groups.order', '>=', $newOrder)
            ->where('rule_groups.order', '<', $oldOrder)
            ->where('rule_groups.id', '!=', $ruleGroup->id)
            ->increment('order')
        ;
        $ruleGroup->order = $newOrder;
        Log::debug(sprintf('Order of group #%d ("%s") is now %d', $ruleGroup->id, $ruleGroup->title, $newOrder));
        $ruleGroup->save();
    }

    /**
     * Create a rule group for the current user and set its position if supplied.
     *
     * @param array $data Title, description, optional active flag and optional order.
     *
     * @return RuleGroup Newly persisted rule group.
     */
    #[Override]
    public function store(array $data): RuleGroup
    {
        $newRuleGroup = new RuleGroup([
            'user_id'       => $this->user->id,
            'user_group_id' => $this->user->user_group_id,
            'title'         => $data['title'],
            'description'   => $data['description'],
            'order'         => 31_337,
            'active'        => array_key_exists('active', $data) ? $data['active'] : true,
        ]);
        $newRuleGroup->save();
        $this->resetOrder();
        if (array_key_exists('order', $data)) {
            $this->setOrder($newRuleGroup, $data['order']);
        }

        return $newRuleGroup;
    }

    /**
     * Apply the supplied changes to an existing rule group.
     *
     * @param RuleGroup $ruleGroup Existing rule group to modify.
     * @param array $data Optional title, description, active flag and order changes.
     *
     * @return RuleGroup Updated rule group.
     */
    #[Override]
    public function update(RuleGroup $ruleGroup, array $data): RuleGroup
    {
        // update the account:
        if (array_key_exists('title', $data)) {
            $ruleGroup->title = $data['title'];
        }
        if (array_key_exists('description', $data)) {
            $ruleGroup->description = $data['description'];
        }
        if (array_key_exists('active', $data)) {
            $ruleGroup->active = $data['active'];
        }
        // order
        if (array_key_exists('order', $data) && $ruleGroup->order !== $data['order']) {
            $this->resetOrder();
            $this->setOrder($ruleGroup, (int) $data['order']);
        }

        $ruleGroup->save();

        return $ruleGroup;
    }

    private function resetRuleActionOrder(Rule $rule): void
    {
        $actions = $rule->ruleActions()->orderBy('order', 'ASC')->orderBy('active', 'DESC')->orderBy('action_type', 'ASC')->get();
        $index   = 1;

        /** @var RuleAction $action */
        foreach ($actions as $action) {
            if ($action->order !== $index) {
                $action->order = $index;
                $action->save();
                Log::debug(sprintf('Rule action #%d was on spot %d but must be on spot %d', $action->id, $action->order, $index));
            }
            ++$index;
        }
    }

    private function resetRuleTriggerOrder(Rule $rule): void
    {
        $triggers = $rule->ruleTriggers()->orderBy('order', 'ASC')->orderBy('active', 'DESC')->orderBy('trigger_type', 'ASC')->get();
        $index    = 1;

        /** @var RuleTrigger $trigger */
        foreach ($triggers as $trigger) {
            $order = $trigger->order;
            if ($order !== $index) {
                $trigger->order = $index;
                $trigger->save();
                Log::debug(sprintf('Rule trigger #%d was on spot %d but must be on spot %d', $trigger->id, $order, $index));
            }
            ++$index;
        }
    }
}
