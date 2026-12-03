/*
 * get-variable.js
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

import Get from "../api/preferences/index.js";
import Post from "../api/preferences/post.js";

/**
 * Read a preference from the page or browser cache when valid, otherwise from the API.
 *
 * @param {string} name Preference key to look up on window, in the store, or on the server.
 * @param {*} [defaultValue=null] Data to submit if the API read fails; an empty string is returned without submission.
 *
 * @returns {Promise<*>} Resolves to cached or fetched data, the submitted preference's saved data, or the unsaved empty-string fallback.
 */
export function getVariable(name, defaultValue = null) {
    const validCache = window.store.get("cacheValid");
    // console.log('Cache valid: ', validCache);
    // currently unused, window.X can be used by the blade template
    // to make things available quicker than if the store has to grab it through the API.
    // then again, it's not that slow.
    if (validCache && Object.hasOwn(window, name)) {
        console.log('Returning "' + name + '" from window with value: ', window[name]);
        return Promise.resolve(window[name]);
    }
    // load from store2, if it's present.
    const fromStore = window.store.get(name);
    if (validCache && typeof fromStore !== "undefined") {
        console.log('Returning "' + name + '" from store with value: ', fromStore);
        return Promise.resolve(fromStore);
    }
    let getter = new Get();

    return getter
        .getByName(name)
        .then((response) => {
            console.log('Returning "' + name + '" from server with value: ', parseResponse(name, response));
            return Promise.resolve(parseResponse(name, response));
        })
        .catch((error) => {
            console.log(error);
            if ("" === defaultValue) {
                // do not try to store empty strings.
                return Promise.resolve(defaultValue);
            }
            // preference does not exist (yet).
            // POST it and then return it anyway.
            let poster = new Post();
            return poster.post(name, defaultValue).then((response) => {
                console.log('Returning "' + name + '" from POST with value: ', parseResponse(name, response));
                return Promise.resolve(parseResponse(name, response));
            });
        });
}

/**
 * Extract the value of one preference and cache it under the supplied key.
 *
 * @param {string} name Browser store key under which to save the extracted data.
 * @param {import("axios").AxiosResponse} response Single-preference response with the value at data.data.attributes.data.
 *
 * @returns {*} Preference data extracted from the response and written to the browser store.
 */
export function parseResponse(name, response) {
    let value = response.data.data.attributes.data;
    window.store.set(name, value);
    return value;
}
