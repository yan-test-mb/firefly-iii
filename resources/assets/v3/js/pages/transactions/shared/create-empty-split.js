/*
 * create-empty-split.js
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

import formatDate from "../../../util/format-date.js";

/**
 * Create the account state used by an unselected source or destination field.
 *
 * @returns {{id: string, name: string, alpine_name: string, disabled: boolean, loading: boolean}} Blank account fields with input enabled and no pending load.
 */
export function getAccount() {
    return {
        id: "",
        name: "",
        alpine_name: "",
        disabled: false,
        loading: false,
    };
}

/**
 * Initialize the validation-error slots used by a transaction split.
 *
 * @returns {Object<string, string[]>} Map of form field names to independent empty error-message arrays.
 */
export function defaultErrorSet() {
    return {
        description: [],

        // amount information:
        amount: [],
        currency_code: [],
        foreign_amount: [],
        foreign_currency_code: [],

        // source and destination
        source_account: [],
        destination_account: [],

        // meta data information:
        budget_id: [],
        category_name: [],
        piggy_bank_id: [],
        bill_id: [],
        tags: [],
        notes: [],

        // other meta fields:
        internal_reference: [],
        external_url: [],

        // map
        latitude: [],
        longitude: [],
        zoom_level: [],

        // date and time
        date: [],
        interest_date: [],
        book_date: [],
        process_date: [],
        due_date: [],
        payment_date: [],
        invoice_date: [],
    };
}

/**
 * Initialize a new, unsaved split for the transaction form.
 *
 * @returns {object} Form entry with a local date and time, EUR as the initial currency, blank accounts and metadata, and empty validation errors.
 */
export function createEmptySplit() {
    let now = new Date();
    let formatted = formatDate(now, "yyyy-MM-dd HH:mm");
    return {
        transaction_journal_id: 0,
        description: "",
        reconciled: false,
        ogReconciled: false,

        // amount information:
        amount: "",
        currency_code: "EUR",
        foreign_amount: "",
        foreign_currency_code: "",

        // source and destination
        source_account: getAccount(),
        destination_account: getAccount(),

        // meta data information:
        budget_id: null,
        category_name: "",
        piggy_bank_id: null,
        bill_id: 0,
        tags: [],
        notes: "",

        // other meta fields:
        internal_reference: "",
        external_url: "",

        // map
        hasLocation: false,
        latitude: null,
        longitude: null,
        zoom_level: null,

        // date and time
        date: formatted,
        date_disabled: false,
        interest_date: "",
        book_date: "",
        process_date: "",
        due_date: "",
        payment_date: "",
        invoice_date: "",

        errors: defaultErrorSet(),
    };
}
