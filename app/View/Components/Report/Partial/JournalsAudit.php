<?php

/*
 * JournalsAudit.php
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

namespace FireflyIII\View\Components\Report\Partial;

use FireflyIII\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

final class JournalsAudit extends Component
{
    public array $journals;
    public array $auditData;
    public Account $account;

    /**
     * Create a new component instance.
     *
     * @param array $journals Journals of the account in the audit period, as arrays with amounts, dates and linked budget, category and bill IDs.
     * @param array $auditData Audit report data keyed by account ID; each entry holds the currency and the journals.
     * @param Account $account Account the audit table is for.
     */
    public function __construct(array $journals, array $auditData, Account $account)
    {
        $this->journals  = $journals;
        $this->auditData = $auditData;
        $this->account   = $account;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View The components/report/partial/journals-audit.blade.php view that renders this component.
     */
    #[Override]
    public function render(): View
    {
        return view('components.report.partial.journals-audit');
    }
}
