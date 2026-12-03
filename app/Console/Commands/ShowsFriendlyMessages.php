<?php

/*
 * ShowsFriendlyMessages.php
 * Copyright (c) 2023 james@firefly-iii.org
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

namespace FireflyIII\Console\Commands;

/**
 * Trait ShowsFriendlyMessages
 */
trait ShowsFriendlyMessages
{
    /**
     * Print an indented console error prefixed with a failure marker.
     *
     * @param string $message Error text to trim and write to the console.
     *
     * @return void No value; the formatted error is printed.
     */
    public function friendlyError(string $message): void
    {
        $this->error(sprintf('  [x]  %s', trim($message)));
    }

    /**
     * Print an informational message using the neutral console style.
     *
     * @param string $message Informational text to write to the console.
     *
     * @return void No value; the message is printed with the neutral info marker.
     */
    public function friendlyInfo(string $message): void
    {
        $this->friendlyNeutral($message);
    }

    /**
     * Print an indented console line without a status marker.
     *
     * @param string $message Line text to trim and indent.
     *
     * @return void No value; the indented line is printed.
     */
    public function friendlyLine(string $message): void
    {
        $this->line(sprintf('      %s', trim($message)));
    }

    /**
     * Print an indented console line with an informational marker.
     *
     * @param string $message Neutral status text to trim and prefix with the info marker.
     *
     * @return void No value; the formatted information is printed.
     */
    public function friendlyNeutral(string $message): void
    {
        $this->line(sprintf('  [i] %s', trim($message)));
    }

    /**
     * Print a positive status message with a check mark.
     *
     * @param string $message Success text to trim and write as console information.
     *
     * @return void No value; the formatted success message is printed.
     */
    public function friendlyPositive(string $message): void
    {
        $this->info(sprintf('  [✓] %s', trim($message)));
    }

    /**
     * Print an indented console warning with an exclamation marker.
     *
     * @param string $message Warning text to trim and write in the warning style.
     *
     * @return void No value; the formatted warning is printed.
     */
    public function friendlyWarning(string $message): void
    {
        $this->warn(sprintf('  [!] %s', trim($message)));
    }
}
