<?php

/**
 * RuleForm.php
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

namespace FireflyIII\Support\Form;

use FireflyIII\Models\RuleGroup;
use FireflyIII\Repositories\RuleGroup\RuleGroupRepositoryInterface;

/**
 * Class RuleForm
 * TODO cleanup and describe
 */
final class RuleForm
{
    use FormSupport;

    /**
     * Renders a select field with all of the user's rule groups.
     *
     * @param string $name The name of the form field, also used to find its label, old input and errors.
     * @param mixed $value The value that is selected or filled in, or null to use old input.
     * @param array|null $options Extra settings for the field, such as label, helpText, placeholder and HTML attributes.
     *
     * @return string The HTML of the form field.
     */
    public function ruleGroupList(string $name, mixed $value = null, ?array $options = null): string
    {
        /** @var RuleGroupRepositoryInterface $groupRepos */
        $groupRepos = app(RuleGroupRepositoryInterface::class);

        // get all currencies:
        $list       = $groupRepos->get();
        $array      = [];

        /** @var RuleGroup $group */
        foreach ($list as $group) {
            $array[$group->id] = $group->title;
        }

        return $this->select($name, $array, $value, $options);
    }

    /**
     * Renders a select field with a "(none)" choice and the user's rule groups, leaving out the rule group set as "hidden" in the options.
     *
     * @param string $name The name of the form field, also used to find its label, old input and errors.
     * @param mixed $value The value that is selected or filled in, or null to use old input.
     * @param array|null $options Extra settings for the field, such as label, helpText, placeholder and HTML attributes.
     *
     * @return string The HTML of the form field.
     */
    public function ruleGroupListWithEmpty(string $name, mixed $value = null, ?array $options = null): string
    {
        $options ??= [];
        $options['class'] = 'form-control';

        /** @var RuleGroupRepositoryInterface $groupRepos */
        $groupRepos       = app(RuleGroupRepositoryInterface::class);

        // get all currencies:
        $list             = $groupRepos->get();
        $array            = [0 => (string) trans('firefly.none_in_select_list')];

        /** @var RuleGroup $group */
        foreach ($list as $group) {
            if (array_key_exists('hidden', $options) && (int) $options['hidden'] !== $group->id) {
                $array[$group->id] = $group->title;
            }
        }

        return $this->select($name, $array, $value, $options);
    }
}
