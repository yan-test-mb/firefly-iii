<?php

/**
 * GeneratorInterface.php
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

namespace FireflyIII\Generator\Chart\Basic;

/**
 * Interface GeneratorInterface.
 */
interface GeneratorInterface
{
    /**
     * Build a Chart.js pie dataset with per-slice currency symbols.
     *
     * @param array $data Slice names mapped to records with amount and currency_symbol.
     *
     * @return array Chart labels and one dataset containing positive values, background colors, and currency symbols.
     */
    public function multiCurrencyPieChart(array $data): array;

    /**
     * Build a Chart.js chart with multiple named series.
     *
     * Will generate a Chart JS compatible array from the given input. Expects this format.
     *
     * Will take labels for all from first set.
     *
     * 0: [
     *    'label' => 'label of set',
     *    'type' => bar or line, optional
     *    'yAxisID' => ID of yAxis, optional, will not be included when unused.
     *    'fill' => if to fill a line? optional, will not be included when unused.
     *    'entries' =>
     *        [
     *          key => [value => x, 'currency_symbol' => 'x']
     *        ]
     *    ]
     * 1: [
     *    'label' => 'label of another set',
     *    'type' => bar or line, optional
     *    'yAxisID' => ID of yAxis, optional, will not be included when unused.
     *    'fill' => if to fill a line? optional, will not be included when unused.
     *    'entries' =>
     *        [
     *         key => [value => x, 'currency_symbol' => 'x']
     *        ]
     *    ]
     *
     *  // it's five.
     *
     * @param array $data Series with entries keyed by label and optional chart type, axis, fill, currency symbol, and color.
     * @param array $labels Explicit category labels; an empty list derives labels from the first series.
     *
     * @return array Chart labels and formatted datasets, or an empty array when there are no series.
     */
    public function multiSet(array $data, array $labels = []): array;

    /**
     * Build a single-currency Chart.js pie chart.
     *
     * Expects data as:.
     *
     * key => value
     *
     * @param array $data Slice names mapped to numeric amounts.
     *
     * @return array Chart labels and one dataset of positive slice amounts and background colors.
     */
    public function pieChart(array $data): array;

    /**
     * Build a Chart.js chart with one named series.
     *
     * Will generate a (ChartJS) compatible array from the given input. Expects this format:.
     *
     * 'label-of-entry' => value
     *
     * @param string $setLabel Display name for the single dataset.
     * @param array $data Category labels mapped to values in display order.
     *
     * @return array Chart labels and one named dataset containing the corresponding values.
     */
    public function singleSet(string $setLabel, array $data): array;
}
