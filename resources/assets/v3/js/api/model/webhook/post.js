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

export default class Post {
    /**
     * Manually generate webhook messages for a transaction group and request delivery.
     *
     * @param {number|string} webhook ID of the configured webhook to trigger.
     * @param {number|string} transaction Transaction group ID expected by the endpoint.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Empty HTTP 204 Axios response once generation has run and delivery is requested, not a delivery receipt.
     */
    triggerTransaction(webhook, transaction) {
        return api.post("./api/v1/webhooks/" + webhook + "/trigger-transaction/" + transaction, {});
    }

    /**
     * Create a webhook with its delivery and event settings.
     *
     * @param {object} submission Webhook configuration, including the target URL and configured triggers, responses, and deliveries.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the created webhook resource.
     */
    post(submission) {
        let url = "/api/v1/webhooks/";
        return api.post(url, submission);
    }
}
