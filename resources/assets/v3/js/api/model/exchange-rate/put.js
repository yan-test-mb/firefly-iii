/*
 * post.js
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

import { api } from "../../../boot/axios";

export default class Put {
    /**
     * Update one stored exchange rate by its record ID.
     *
     * @param {object} submission Exchange-rate fields to change, such as the rate or its date.
     * @param {object} params Route options containing the exchange-rate record ID in params.id.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the updated exchange-rate resource.
     */
    put(submission, params) {
        let url = "/api/v1/exchange-rates/" + parseInt(params.id);
        return api.put(url, submission);
    }
}
