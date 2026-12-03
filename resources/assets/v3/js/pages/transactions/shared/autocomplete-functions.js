/*
 * autocomplete-functions.js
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

/**
 * Save a selected or typed category name to its split.
 *
 * @param {object|undefined} item Category suggestion containing a name, or undefined for typed text.
 * @param {object} ac Autocomplete instance whose search input supplies the split index and fallback text.
 *
 * @returns {void} Writes the category name to the form entry.
 */
export function changeCategory(item, ac) {
    const index = parseInt(ac._searchInput.attributes["data-index"].value);
    if (typeof item !== "undefined" && item.name) {
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].category_name = item.name;
        return;
    }
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].category_name = ac._searchInput.value;
}

/**
 * Save a selected or typed transaction description to its split.
 *
 * @param {object|undefined} item Transaction suggestion containing a description, or undefined for typed text.
 * @param {object} ac Autocomplete instance whose search input supplies the split index and fallback text.
 *
 * @returns {void} Writes the description to the form entry.
 */
export function changeDescription(item, ac) {
    const index = parseInt(ac._searchInput.attributes["data-index"].value);
    if (typeof item !== "undefined" && item.description) {
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].description = item.description;
        return;
    }
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].description = ac._searchInput.value;
}

/**
 * Update the pending destination account when its autocomplete value changes.
 *
 * @param {object|undefined} item Account suggestion containing a name and currency codes, or undefined for free text.
 * @param {object} ac Autocomplete instance whose search input supplies the split index and typed account name.
 *
 * @returns {void} Updates the split and notifies the form if the destination name changed.
 */
export function changeDestinationAccount(item, ac) {
    // console.log("changeDestinationAccount");
    if (typeof item === "object") {
        // console.log("changed account but did not select(?)", item);
        // changed account but did not select.
        const index = parseInt(ac._searchInput.dataset.index);
        // only do this when the name is different, or we forget the account type.
        const existingName =
            document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account.name ?? "";
        if (existingName === item.name) {
            console.warn('Ignore destination account change to "' + item.name + '"');
            return;
        }
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account = {
            //id: item.id,
            name: item.name,
            alpine_name: item.name,
            //type: item.type,
            currency_code: item.currency_code,
            account_currency_code: item.account_currency_code,
        };
        document.querySelector("#form")._x_dataStack[0].changedDestinationAccount();
    }
    if (typeof item === "undefined") {
        // console.log("item is undefined for some reason(?)");
        const index = parseInt(ac._searchInput.dataset.index);
        // console.log("[b]changeDestinationAccount("+index+")", document.querySelector("#form"));
        let destination = document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account;
        if (destination.name === ac._searchInput.value) {
            console.warn('Ignore hallucinated destination account name change to "' + ac._searchInput.value + '"');
            return;
        }
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account = {
            name: ac._searchInput.value,
            alpine_name: ac._searchInput.value,
        };
        document.querySelector("#form")._x_dataStack[0].changedDestinationAccount();
    }
}

/**
 * Apply a selected destination account to its split.
 *
 * @param {object} item Selected account record containing its ID, name, type, and currency codes.
 * @param {object} ac Autocomplete instance whose search input identifies the split.
 *
 * @returns {void} Replaces the split's destination account and invokes the form's destination-change handler.
 */
export function selectDestinationAccount(item, ac) {
    const index = parseInt(ac._searchInput.attributes["data-index"].value);
    // console.log("selectDestinationAccount(" + index + ")");
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account = {
        id: item.id,
        name: item.name,
        alpine_name: item.name,
        type: item.type,
        currency_code: item.currency_code,
        account_currency_code: item.account_currency_code,
    };
    // document.querySelector("#form")._x_dataStack[0].entries[index].destination_account = {
    //     id: item.id,
    //     name: item.name,
    //     alpine_name: item.name,
    //     type: item.type,
    //     currency_code: item.currency_code,
    //     account_currency_code: item.account_currency_code,
    // };
    document
        .querySelector("#form")
        ._x_dataStack[0].changedDestinationAccount("selectDestinationAccount(" + index + ")");
}

/**
 * Update the source account from an autocomplete item or manually typed name.
 *
 * @param {object|undefined} item Account record with ID, name, type, and currency codes, or undefined for free text.
 * @param {object} ac Autocomplete instance whose search input supplies the split index and typed account name.
 *
 * @returns {void} Writes the source account state and invokes the form's source-change handler when applicable.
 */
export function changeSourceAccount(item, ac) {
    if (typeof item === "object") {
        // changed account but did not select.
        const index = parseInt(ac._searchInput.attributes["data-index"].value);
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account = {
            id: item.id,
            name: item.name,
            alpine_name: item.name,
            type: item.type,
            currency_code: item.currency_code,
            account_currency_code: item.account_currency_code,
        };
        document.querySelector("#form")._x_dataStack[0].changedSourceAccount();
    }

    if (typeof item === "undefined") {
        const index = parseInt(ac._searchInput.attributes["data-index"].value);
        let source = document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account;
        if (source.name === ac._searchInput.value) {
            return;
        }
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account = {
            name: ac._searchInput.value,
            alpine_name: ac._searchInput.value,
        };
        document.querySelector("#form")._x_dataStack[0].changedSourceAccount(index);
    }
}

/**
 * Apply a selected source account to its split.
 *
 * @param {object} item Selected account record containing its ID, name, type, and currency codes.
 * @param {object} ac Autocomplete instance whose search input identifies the split.
 *
 * @returns {void} Replaces the split's source account and invokes the form's source-change handler.
 */
export function selectSourceAccount(item, ac) {
    const index = parseInt(ac._searchInput.attributes["data-index"].value);
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account = {
        id: item.id,
        name: item.name,
        alpine_name: item.name,
        type: item.type,
        currency_code: item.currency_code,
        account_currency_code: item.account_currency_code,
    };
    // console.log('$data', document.querySelector("#form")._x_dataStack[0].$data);
    // document.querySelector("#form")._x_dataStack[0].entries[index].source_account = {
    //     id: item.id,
    //     name: item.name,
    //     alpine_name: item.name,
    //     type: item.type,
    //     currency_code: item.currency_code,
    //     account_currency_code: item.account_currency_code,
    // };
    document.querySelector("#form")._x_dataStack[0].changedSourceAccount(index);
}
