<?php

/**
 * UpdateRequestInterface.php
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

namespace FireflyIII\Services\FireflyIIIOrg\Update;

use Carbon\Carbon;

/**
 * Interface UpdateRequestInterface
 */
interface UpdateRequestInterface
{
    /**
     * Compare the installed build with the newest eligible release.
     *
     * @param string $currentVersion Installed Firefly III version; development versions are compared by build time.
     * @param Carbon $currentBuild Publication cutoff and timestamp of the installed build.
     * @param string $channel Update channel used to filter prereleases; stable excludes alpha and beta, while beta excludes alpha.
     *
     * @return UpdateResponse Update status and, when an eligible release exists, its version and publication timestamp.
     */
    public function getUpdateInformation(string $currentVersion, Carbon $currentBuild, string $channel): UpdateResponse;
}
