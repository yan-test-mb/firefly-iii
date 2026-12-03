<?php

/*
 * IntervalException.php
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

namespace FireflyIII\Exceptions;

use Exception;
use FireflyIII\Support\Calendar\Periodicity;
use Override;
use Throwable;

/**
 * Class IntervalException
 */
final class IntervalException extends Exception
{
    public array       $availableIntervals = [];
    public Periodicity $periodicity        = Periodicity::Monthly;

    /** @var string */
    #[Override]
    protected $message                     = 'The periodicity %s is unknown. Choose one of available periodicity: %s';

    /**
     * Construct an interval exception with optional chained context.
     *
     * @param string $message Diagnostic text explaining the interval error.
     * @param int $code Numeric exception code, defaulting to zero.
     * @param Throwable|null $previous Previous error that caused this exception, or null when there is no underlying exception.
     */
    public function __construct(string $message = '', int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Build an exception describing an unsupported periodicity and listing the accepted choices.
     *
     * @param Periodicity $periodicity Requested periodicity not supported by the caller.
     * @param array $intervals Supported periodicity labels to include in the exception message.
     * @param int $code Numeric exception code, defaulting to zero.
     * @param Throwable|null $previous Underlying error, or null if this is the originating exception.
     *
     * @return self New exception containing the rejected periodicity and the supported interval labels.
     */
    public static function unavailable(Periodicity $periodicity, array $intervals, int $code = 0, ?Throwable $previous = null): self
    {
        $message                       = sprintf('The periodicity %s is unknown. Choose one of available periodicity: %s', $periodicity->name, implode(', ', $intervals));

        $exception                     = new self($message, $code, $previous);
        $exception->periodicity        = $periodicity;
        $exception->availableIntervals = $intervals;

        return $exception;
    }
}
