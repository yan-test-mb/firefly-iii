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
     * Adds extra data, such as notes, meta data and related objects, to each model in the collection.
     *
     * @param Collection $collection The models (or arrays) to enrich.
     *
     * @return Collection The same models, with the collected data added.
     */
    public function enrich(Collection $collection): Collection;

    /**
     * Adds extra data, such as notes, meta data and related objects, to a single model.
     *
     * @param array|Model $model The model, or array, to enrich.
     *
     * @return array|Model The same model or array, with the collected data added.
     */
    public function enrichSingle(array|Model $model): array|Model;

    /**
     * Sets the user, and that user's financial administration, whose data is used for the enrichment.
     *
     * @param User $user The user who owns the models being enriched.
     *
     * @return void Nothing is returned.
     */
    public function setUser(User $user): void;

    /**
     * Sets the financial administration whose data is used for the enrichment.
     *
     * @param UserGroup $userGroup The financial administration that holds the models being enriched.
     *
     * @return void Nothing is returned.
     */
    public function setUserGroup(UserGroup $userGroup): void;
}
