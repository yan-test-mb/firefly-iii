/*
 * keyup-from-category.js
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
 * Submit the form on Enter from the destination account input if its suggestions are closed.
 *
 * @param {KeyboardEvent} e Key release from the destination account input; its next sibling is the suggestion list.
 *
 * @returns {void} Invokes the save handler for Enter when the suggestion list is hidden.
 */
export function keyUpFromDestination(e) {
    let target = null === e.currentTarget ? null : e.currentTarget.nextSibling;
    if ("Enter" === e.key && "UL" === target.nodeName && !target.classList.contains("show")) {
        this.save();
    }
}
