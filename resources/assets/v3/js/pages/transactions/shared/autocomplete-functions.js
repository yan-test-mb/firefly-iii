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

export function changeCategory(item, autocomplete) {
    const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
    if (typeof item !== "undefined" && item.name) {
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].category_name = item.name;
        return;
    }
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].category_name = autocomplete._searchInput.value;
}

export function changeDescription(item, autocomplete) {
    const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
    if (typeof item !== "undefined" && item.description) {
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].description = item.description;
        return;
    }
    document.querySelector("#form")._x_dataStack[0].$data.entries[index].description = autocomplete._searchInput.value;
}

export function changeDestinationAccount(item, autocomplete) {
    // console.log("changeDestinationAccount");
    if (typeof item === "object") {
        // console.log("changed account but did not select(?)", item);
        // changed account but did not select.
        const index = parseInt(autocomplete._searchInput.dataset.index);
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
        const index = parseInt(autocomplete._searchInput.dataset.index);
        // console.log("[b]changeDestinationAccount("+index+")", document.querySelector("#form"));
        let destination = document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account;
        if (destination.name === autocomplete._searchInput.value) {
            console.warn('Ignore hallucinated destination account name change to "' + autocomplete._searchInput.value + '"');
            return;
        }
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].destination_account = {
            name: autocomplete._searchInput.value,
            alpine_name: autocomplete._searchInput.value,
        };
        document.querySelector("#form")._x_dataStack[0].changedDestinationAccount();
    }
}

export function selectDestinationAccount(item, autocomplete) {
    const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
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

export function changeSourceAccount(item, autocomplete) {
    if (typeof item === "object") {
        // changed account but did not select.
        const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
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
        const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
        let source = document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account;
        if (source.name === autocomplete._searchInput.value) {
            return;
        }
        document.querySelector("#form")._x_dataStack[0].$data.entries[index].source_account = {
            name: autocomplete._searchInput.value,
            alpine_name: autocomplete._searchInput.value,
        };
        document.querySelector("#form")._x_dataStack[0].changedSourceAccount(index);
    }
}

export function selectSourceAccount(item, autocomplete) {
    const index = parseInt(autocomplete._searchInput.attributes["data-index"].value);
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
