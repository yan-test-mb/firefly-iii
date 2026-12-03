/*
 * get-variables.js
 * Copyright (c) 2026 james@firefly-iii.org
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

import Get from "../api/preferences/index.js";

/**
 * Fetch several preferences directly from the API and refresh their cached values.
 *
 * @param {string[]} preferences Preference keys to send together in the list request.
 *
 * @returns {Promise<Object<string, *>|undefined>} Resolves to fetched values keyed by preference name, or undefined for an empty request or failed fetch.
 */
export function getFreshVariables(preferences) {
    let chain = Promise.resolve();
    let result = {};
    if (preferences.length > 0) {
        let getter = new Get();
        chain = chain.then(() => {
            let names = preferences.join(",");
            return getter
                .getList(names)
                .then((response) => {
                    let parsed = parseResponses(response);
                    result = Object.assign(result, parsed);
                    return Promise.resolve(result);
                })
                .catch((error) => {
                    console.error(error);
                });
        });
    }
    return chain;
}

/**
 * Extract a preference list and cache the returned values.
 *
 * @param {import("axios").AxiosResponse} response Preference-list response with attributes.name and attributes.data on each resource.
 *
 * @returns {Object<string, *>} Map of the returned preference names to their stored data values.
 */
export function parseResponses(response) {
    let result = {};
    for (let i in response.data.data) {
        if (Object.hasOwn(response.data.data, i)) {
            let current = response.data.data[i];
            result[current.attributes.name] = current.attributes.data;
            window.store.set(current.attributes.name, current.attributes.data);
        }
    }
    // console.log('parseResponses', result);
    return result;
}
