<?php

/*
 * EmptyPage.php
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

namespace FireflyIII\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class EmptyPage extends Component
{
    public string $route;
    public string $objectType;
    public string $type;

    /**
     * Create a new component instance.
     *
     * @param string $route URL of the "create" button; an empty string hides the button.
     * @param string $objectType Object subtype used in the translation keys (for example "asset" or "default").
     * @param string $type Object kind used in the translation keys, such as "budgets", "tags" or "accounts".
     */
    public function __construct(string $route, string $objectType, string $type)
    {
        $this->route      = $route;
        $this->objectType = $objectType;
        $this->type       = $type;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/empty-page.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.empty-page');
    }
}
