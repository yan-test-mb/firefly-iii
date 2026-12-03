/*
 * post.js
 * Copyright (c) 2024 james@firefly-iii.org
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
     * Create an attachment record before sending the file contents.
     *
     * @param {string} fileName Original name of the file to attach.
     * @param {string} attachableType API resource type that owns the attachment, such as TransactionJournal.
     * @param {number|string} attachableId ID of the owner within that resource type.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the created attachment resource, whose ID is used for the upload.
     */
    post(fileName, attachableType, attachableId) {
        let url = "/api/v1/attachments";
        return api.post(url, {
            filename: fileName,
            attachable_type: attachableType,
            attachable_id: attachableId,
        });
    }

    /**
     * Upload raw file contents to an existing attachment record.
     *
     * @param {number|string} id ID returned when the attachment record was created.
     * @param {Blob|ArrayBuffer} data Raw file bytes sent as the request body.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Empty HTTP 204 Axios response when saved; an empty or unsavable body is rejected with HTTP 422.
     */
    upload(id, data) {
        let url = "./api/v1/attachments/" + id + "/upload";
        return api.post(url, data);
    }
}
