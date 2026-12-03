/*
 * get-nearest-table.js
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

/**
 * Walk upward from a DOM element to find its first ancestor of the requested tag.
 *
 * @param {Element|null|undefined} htmlElementNode Starting element; the search begins at its parent.
 * @param {string} tagName Lowercase ancestor tag to match, such as table or td.
 *
 * @returns {Element|undefined} First matching ancestor, or undefined for a missing start node; reaching a non-element parent can throw.
 */
export default function (htmlElementNode, tagName) {
    while (htmlElementNode) {
        htmlElementNode = htmlElementNode.parentNode;
        if (tagName === htmlElementNode.tagName.toLowerCase()) {
            return htmlElementNode;
        }
    }
    return undefined;
}
