<?php

/*
 * EnricherInterface.php
 * Copyright (c) 2024 james@firefly-iii.org.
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
 * along with this program.  If not, see https://www.gnu.org/licenses/.
 */

declare(strict_types=1);

namespace FireflyIII\Support\JsonApi\Enrichments;

use FireflyIII\Models\UserGroup;
use FireflyIII\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface EnrichmentInterface
{
    /**
     * Enrich.
     *
     * @param Collection $collection Collection.
     *
     * @return Collection The resulting Collection.
     */
    public function enrich(Collection $collection): Collection;

    /**
     * Enrich single.
     *
     * @param array|Model $model Model.
     *
     * @return array|Model The resulting array|Model.
     */
    public function enrichSingle(array|Model $model): array|Model;

    /**
     * Set user.
     *
     * @param User $user User.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;

    /**
     * Set user group.
     *
     * @param UserGroup $userGroup User group.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void;
}
