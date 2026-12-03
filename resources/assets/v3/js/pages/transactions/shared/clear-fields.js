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
 * Reset a split's source account to an empty form account.
 *
 * @param {number} index Zero-based position of the split whose source is cleared.
 *
 * @returns {void} Replaces the source account and triggers transaction type detection.
 */
export function clearSourceAccount(index) {
    this.entries[index].source_account = getAccount();
    this.detectTransactionType();
}

/**
 * Reset a split's destination account and clear its bound name.
 *
 * @param {number} index Zero-based position of the split whose destination is cleared.
 *
 * @returns {void} Replaces the destination account and triggers transaction type detection.
 */
export function clearDestinationAccount(index) {
    this.entries[index].destination_account = getAccount();
    this.entries[index].destination_account.alpine_name = null; // very sneaky trick.
    this.detectTransactionType();
}
/**
 * Remove the description from a split.
 *
 * @param {number} index Zero-based position of the split whose description is cleared.
 *
 * @returns {void} Sets the split's description to an empty string in place.
 */
export function clearDescription(index) {
    this.entries[index].description = "";
}
/**
 * Clear a split's main amount and recompute the group total.
 *
 * @param {number} index Zero-based position of the split whose amount is cleared.
 *
 * @returns {void} Blanks the amount on the split and updates the form's total.
 */
export function clearAmount(index) {
    this.entries[index].amount = "";
    this.changedAmount(null);
}

/**
 * Clear the amount entered in the foreign currency.
 *
 * @param {number} index Zero-based position of the split whose foreign amount is cleared.
 *
 * @returns {void} Blanks the split's foreign amount without changing its currency code.
 */
export function clearForeignAmount(index) {
    this.entries[index].foreign_amount = "";
    // this.changedForeignAmount(null);
}

/**
 * Remove the category name from a split.
 *
 * @param {number} index Zero-based position of the split whose category is cleared.
 *
 * @returns {void} Sets the split's category name to an empty string in place.
 */
export function clearCategory(index) {
    this.entries[index].category_name = "";
}
