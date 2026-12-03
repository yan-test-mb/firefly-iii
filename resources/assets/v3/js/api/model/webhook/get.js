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
     * Request a page of webhooks configured for the current user.
     *
     * @param {object} [params] Query options such as the page number and page size.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with a page of webhook resources and pagination metadata.
     */
    list(params) {
        return api.get("/api/v1/webhooks", { params: params });
    }

    /**
     * Fetch one webhook's configuration.
     *
     * @param {number|string} id ID of the configured webhook.
     * @param {object} [params] Additional query options forwarded to the webhook detail endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the webhook configuration resource.
     */
    show(id, params) {
        return api.get("/api/v1/webhooks/" + parseInt(id), { params: params });
    }
    /**
     * List messages generated for a webhook.
     *
     * @param {number|string} id ID of the webhook that owns the messages.
     * @param {object} [params] Query options such as page number for the webhook messages.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with a page of webhook message records.
     */
    messages(id, params) {
        return api.get("/api/v1/webhooks/" + parseInt(id) + "/messages", {
            params: params,
        });
    }
    /**
     * Fetch one generated message belonging to a webhook.
     *
     * @param {number|string} webhook ID of the webhook that owns the message.
     * @param {number|string} message ID of the generated message.
     * @param {object} [params] Additional query options forwarded to the message endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the webhook message record and its payload.
     */
    message(webhook, message, params) {
        return api.get("/api/v1/webhooks/" + parseInt(webhook) + "/messages/" + parseInt(message), { params: params });
    }
    /**
     * List delivery attempts for a generated webhook message.
     *
     * @param {number|string} webhook ID of the webhook that owns the message.
     * @param {number|string} message ID of the message whose delivery history is requested.
     * @param {object} [params] Query options such as the page number for delivery attempts.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with a page of delivery-attempt records for the specified message.
     */
    attempts(webhook, message, params) {
        return api.get("/api/v1/webhooks/" + parseInt(webhook) + "/messages/" + parseInt(message) + "/attempts", {
            params: params,
        });
    }
}
