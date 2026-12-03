/*
 * clear-fields.js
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

import { getAccount } from "./create-empty-split.js";

/**
 * Clear source account.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearSourceAccount(index) {
    this.entries[index].source_account = getAccount();
    this.detectTransactionType();
}

/**
 * Clear destination account.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearDestinationAccount(index) {
    this.entries[index].destination_account = getAccount();
    this.entries[index].destination_account.alpine_name = null; // very sneaky trick.
    this.detectTransactionType();
}
/**
 * Clear description.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearDescription(index) {
    this.entries[index].description = "";
}
/**
 * Clear amount.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearAmount(index) {
    this.entries[index].amount = "";
    this.changedAmount(null);
}

/**
 * Clear foreign amount.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearForeignAmount(index) {
    this.entries[index].foreign_amount = "";
    // this.changedForeignAmount(null);
}

/**
 * Clear category.
 *
 * @param {*} index Index.
 *
 * @returns {void} Nothing is returned.
 */
export function clearCategory(index) {
    this.entries[index].category_name = "";
}
