/*
 * basic.js
 * Copyright (c) 2021 james@firefly-iii.org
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

export default class Preferences {
    /**
     * Fetch one of the current user's stored preferences.
     *
     * @param {string} name Key under which the preference is stored.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the preference resource containing the stored value.
     */
    getByName(name) {
        return api.get("/api/v1/preferences/" + name);
    }
    /**
     * Fetch several user preferences in one request.
     *
     * @param {string} names Comma-separated preference keys placed in the request path.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with preference resources containing the names and stored values.
     */
    getList(names) {
        return api.get("/api/v1/preferences-list/" + names);
    }
    /**
     * Read a preference directly from the API without looking in the client cache.
     *
     * @param {string} name Key of the preference to read from the server.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the server's preference resource with its name and saved value.
     */
    getByNameNow(name) {
        return api.get("/api/v1/preferences/" + name);
    }

    /**
     * Save a value for a named user preference.
     *
     * @param {string} name Preference key to create or overwrite.
     * @param {*} value Data to store; its shape depends on the setting.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the saved preference resource.
     */
    postByName(name, value) {
        return api.post("/api/v1/preferences", { name: name, data: value });
    }
}
