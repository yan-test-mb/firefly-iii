/*
 * load-default-coordinates.js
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

import Configuration from "../../../api/configuration/get.js";

/**
 * Fetch the configured initial map location for a transaction without coordinates.
 *
 * @returns {Promise<object>} Resolves to the configured latitude, longitude, and zoom_level values.
 */
export function loadDefaultCoordinates() {
    return new Configuration().getByName("firefly.default_location").then((data) => {
        return data.data.data.value;
    });
}
