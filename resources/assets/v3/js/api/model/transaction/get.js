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

import { api } from "../../../boot/axios";

export default class Get {
    /**
     *
     * @param params
     * @returns {Promise<AxiosResponse<any>>}
     */
    list(params) {
        return api.get("/api/v1/transactions", { params: params });
    }
    /**
     * Fetch a transaction group and the journal splits it contains.
     *
     * @param {number|string} id Transaction group ID.
     * @param {object} [params] Additional query options forwarded to the transaction-group endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the transaction group resource and its splits.
     */
    show(id, params) {
        return api.get("/api/v1/transactions/" + parseInt(id), {
            params: params,
        });
    }
    /**
     * Fetch the transaction represented by one journal ID.
     *
     * @param {number|string} id Transaction journal ID, not a transaction group ID.
     * @param {object} [params] Additional query options forwarded to the journal endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the transaction resource for the requested journal.
     */
    showJournal(id, params) {
        return api.get("/api/v1/transaction-journals/" + parseInt(id), {
            params: params,
        });
    }
    /**
     * List relationships involving a transaction journal.
     *
     * @param {number|string} id Journal ID whose inward and outward links are requested.
     * @param {object} [params] Query options forwarded to the journal's links endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the links involving the requested journal.
     */
    transactionLinks(id, params) {
        return api.get("/api/v1/transaction-journals/" + parseInt(id) + "/links", { params: params });
    }
}
