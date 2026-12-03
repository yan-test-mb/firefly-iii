<?php

/**
 * CategoryUpdateRequest.php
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

namespace FireflyIII\Api\V1\Requests\Models\Category;

use FireflyIII\Models\Category;
use FireflyIII\Support\Request\ChecksLogin;
use FireflyIII\Support\Request\ConvertsDataTypes;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Class UpdateRequest
 */
final class UpdateRequest extends FormRequest
{
    use ChecksLogin;
    use ConvertsDataTypes;

    protected array $acceptedRoles = [];

    /**
     * Normalize supplied updates to a transaction category.
     *
     * Get all data from the request.
     *
     * @return array Map of changes to category name, color, notes, or object group.
     */
    public function getAll(): array
    {
        $fields = [
            'name'               => ['name', 'convertString'],
            'color'              => ['color', 'convertString'],
            'notes'              => ['notes', 'stringWithNewlines'],
            'object_group_id'    => ['object_group_id', 'convertInteger'],
            'object_group_title' => ['object_group_title', 'convertString'],
        ];

        return $this->getAllData($fields);
    }

    /**
     * Validate changes to a category's display details or group assignment.
     *
     * The rules that the incoming request must be matched against.
     *
     * @return array Field rules for category name, notes, color, and object group updates.
     */
    public function rules(): array
    {
        /** @var Category $category */
        $category = $this->route()->parameter('category');

        return [
            'name'               => sprintf('min:1|max:100|uniqueObjectForUser:categories,name,%d', $category->id),
            'notes'              => ['nullable', 'string', 'max:65535'],
            'color'              => ['nullable', 'string', 'max:6', 'regex:/^[0-9a-fA-F]{6}$/'],
            'object_group_id'    => ['numeric', 'belongsToUser:object_groups,id'],
            'object_group_title' => ['min:0', 'max:255'],
        ];
    }
}
