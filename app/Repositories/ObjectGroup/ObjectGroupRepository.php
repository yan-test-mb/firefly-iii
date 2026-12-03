<?php

/**
 * ObjectGroupRepository.php
 * Copyright (c) 2020 james@firefly-iii.org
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

namespace FireflyIII\Repositories\ObjectGroup;

use FireflyIII\Models\ObjectGroup;
use FireflyIII\Models\PiggyBank;
use FireflyIII\Support\Repositories\UserGroup\UserGroupInterface;
use FireflyIII\Support\Repositories\UserGroup\UserGroupTrait;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;

/**
 * Class ObjectGroupRepository
 */
final class ObjectGroupRepository implements ObjectGroupRepositoryInterface, UserGroupInterface
{
    use UserGroupTrait;

    /**
     * Remove the user’s object groups and detach their bills and piggy banks.
     *
     * @return void No value; groups and their memberships are removed.
     */
    #[Override]
    public function deleteAll(): void
    {
        $all = $this->get();

        /** @var ObjectGroup $group */
        foreach ($all as $group) {
            $group->piggyBanks()->sync([]);
            $group->bills()->sync([]);
            $group->delete();
        }
    }

    /**
     * Delete the user’s object groups that have no object memberships.
     *
     * @return void No value; groups with memberships remain.
     */
    #[Override]
    public function deleteEmpty(): void
    {
        $all = $this->get();

        /** @var ObjectGroup $group */
        foreach ($all as $group) {
            $count = DB::table('object_groupables')->where('object_groupables.object_group_id', $group->id)->count();
            if (0 === $count) {
                $group->delete();
            }
        }
    }

    /**
     * Remove an object group after clearing its piggy bank memberships.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return void No value; the group is deleted.
     */
    #[Override]
    public function destroy(ObjectGroup $objectGroup): void
    {
        $list = $objectGroup->piggyBanks;

        /** @var PiggyBank $piggy */
        foreach ($list as $piggy) {
            $piggy->objectGroups()->sync([]);
            $piggy->save();
        }
        $objectGroup->delete();
    }

    /**
     * List the current user’s ordered object groups.
     *
     * @return Collection<int, ObjectGroup> Object groups belonging to the current user.
     */
    #[Override]
    public function get(): Collection
    {
        return $this->user->objectGroups()
            ->with(['piggyBanks', 'bills', 'accounts', 'categories'])
            ->orderBy('order', 'ASC')
            ->orderBy('title', 'ASC')
            ->get()
        ;
    }

    /**
     * Read the bills attached to an object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return Collection<int, \FireflyIII\Models\Bill> Bills currently assigned to the group.
     */
    #[Override]
    public function getBills(ObjectGroup $objectGroup): Collection
    {
        return $objectGroup->bills;
    }

    /**
     * Read the piggy banks attached to an object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     *
     * @return Collection<int, PiggyBank> Piggy banks currently assigned to the group.
     */
    #[Override]
    public function getPiggyBanks(ObjectGroup $objectGroup): Collection
    {
        return $objectGroup->piggyBanks;
    }

    /**
     * Assign consecutive positions to the current user’s object groups.
     *
     * @return void No value; ordering is saved on the groups.
     */
    #[Override]
    public function resetOrder(): void
    {
        Log::debug('Now in resetOrder');
        $list  = $this->get();
        $index = 1;

        /** @var ObjectGroup $objectGroup */
        foreach ($list as $objectGroup) {
            if ($index !== $objectGroup->order) {
                Log::debug(sprintf(
                    'objectGroup #%d ("%s"): order should %d be but is %d.',
                    $objectGroup->id,
                    $objectGroup->title,
                    $index,
                    $objectGroup->order
                ));
                $objectGroup->order = $index;
                $objectGroup->save();
            }
            ++$index;
        }
    }

    /**
     * Search the user’s object groups by title.
     *
     * @param string $query Title substring to match, or an empty string to skip title filtering.
     * @param int $limit Maximum number of matching records to return.
     *
     * @return Collection<int, ObjectGroup> Up to the requested number of matching object groups.
     */
    #[Override]
    public function search(string $query, int $limit): Collection
    {
        $dbQuery = $this->user->objectGroups()->orderBy('order', 'ASC')->orderBy('title', 'ASC');
        if ('' !== $query) {
            // split query on spaces just in case:
            $parts = explode(' ', $query);
            foreach ($parts as $part) {
                $search = sprintf('%%%s%%', $part);
                $dbQuery->whereLike('title', $search);
            }
        }

        return $dbQuery->take($limit)->get(['object_groups.*']);
    }

    /**
     * Move an object group and shift groups between its old and new positions.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     * @param int $newOrder New display position for the group.
     *
     * @return ObjectGroup Saved object group at its new position.
     */
    #[Override]
    public function setOrder(ObjectGroup $objectGroup, int $newOrder): ObjectGroup
    {
        $oldOrder = $objectGroup->order;

        if ($newOrder > $oldOrder) {
            $this->user->objectGroups()
                ->where('object_groups.order', '<=', $newOrder)
                ->where('object_groups.order', '>', $oldOrder)
                ->where('object_groups.id', '!=', $objectGroup->id)
                ->decrement('object_groups.order')
            ;

            $objectGroup->order = $newOrder;
            $objectGroup->save();
        }
        if ($newOrder < $oldOrder) {
            $this->user->objectGroups()
                ->where('object_groups.order', '>=', $newOrder)
                ->where('object_groups.order', '<', $oldOrder)
                ->where('object_groups.id', '!=', $objectGroup->id)
                ->increment('object_groups.order')
            ;

            $objectGroup->order = $newOrder;
            $objectGroup->save();
        }

        Log::debug(sprintf('Objectgroup #%d order is now %d', $objectGroup->id, $newOrder));

        return $objectGroup;
    }

    /**
     * Apply a new title or position to an existing object group.
     *
     * @param ObjectGroup $objectGroup Object group whose fields or memberships to access.
     * @param array $data Optional title and order fields.
     *
     * @return ObjectGroup Updated and saved object group.
     */
    #[Override]
    public function update(ObjectGroup $objectGroup, array $data): ObjectGroup
    {
        if (array_key_exists('title', $data)) {
            $objectGroup->title = $data['title'];
        }

        if (array_key_exists('order', $data)) {
            $this->setOrder($objectGroup, (int) $data['order']);
        }

        $objectGroup->save();

        return $objectGroup;
    }
}
