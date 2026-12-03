/*
 * list.js
 * Copyright (c) 2022 james@firefly-iii.org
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

import { api } from "../../../boot/axios";

export default class Get {
    /**
     * Fetch the stored exchange rates for a direction-specific currency pair.
     *
     * @param {string} from Base currency code, whose units are converted.
     * @param {string} to Quote currency code, into which units are converted.
     * @param {object} [params] Pagination query options, including page and limit.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with a page of rates for the currency pair and pagination metadata.
     */
    get(from, to, params) {
        return api.get("/api/v1/exchange-rates/" + from + "/" + to, {
            params: params,
        });
    }
}
