/*
 * get.js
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

import { api } from "../../boot/axios";

export default class Get {
    /**
     * Request a page of financial administrations accessible to the current user.
     *
     * @param {object} [params] Pagination options for listing user groups.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with a page of user-group resources and pagination metadata.
     */
    list(params) {
        return api.get("/api/v1/user-groups", { params: params });
    }
    /**
     * Fetch the details of one financial administration.
     *
     * @param {number|string} id ID of the user group that represents the administration.
     * @param {object} [params] Query options forwarded to the group detail endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the requested user-group resource.
     */
    get(id, params) {
        return api.get("/api/v1/user-groups/" + parseInt(id), {
            params: params,
        });
    }
}
