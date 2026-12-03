<?php

/*
 * FieldNode.php
 * Copyright (c) 2025 https://github.com/Sobuno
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

namespace FireflyIII\Support\Search\QueryParser;

/**
 * Represents a field operator with value (e.g. amount:100)
 */
final class FieldNode extends Node
{
    /**
     * Creates a node for an operator with its value, such as amount_more:10.
     *
     * @param string $operator The operator name, without a leading "-".
     * @param string $value The value given to the operator.
     * @param bool $prohibited True when the operator was negated with "-".
     */
    public function __construct(
        private readonly string $operator,
        private readonly string $value,
        bool $prohibited = false
    ) {
        $this->prohibited = $prohibited;
    }

    /**
     * Returns the operator name of this node.
     *
     * @return string The operator name, such as "amount_more" or "tag".
     */
    public function getOperator(): string
    {
        return $this->operator;
    }

    /**
     * Returns the value given to the operator.
     *
     * @return string The operator value, such as "10" or "holiday".
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
