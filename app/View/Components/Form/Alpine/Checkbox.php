<?php

/*
 * Checkbox.php
 * Copyright (c) 2026 james@firefly-iii.org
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

namespace FireflyIII\View\Components\Form\Alpine;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class Checkbox extends Component
{
    public string $id;
    public string $value;
    public string $title;

    /**
     * Create a new component instance.
     *
     * @param string $id HTML id and name of the checkbox.
     * @param string $value Name of the Alpine.js property the checkbox is bound to with x-model.
     * @param string $title Translated label text of the checkbox.
     */
    public function __construct(string $id, string $value, string $title)
    {
        $this->id    = $id;
        $this->value = $value;
        $this->title = $title;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/form/alpine/checkbox.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.form.alpine.checkbox');
    }
}
