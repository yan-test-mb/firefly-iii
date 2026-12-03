/*
 * respond-to-first-date-change.js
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

import { api } from "../../../boot/axios";

function parseRepetitionSuggestions(response) {
    let data = response.data;
    let select = document.getElementById("ffInput_repetition_type");
    // currently selected value:
    let currentValue = select.value.split(",")[0];

    select.innerHTML = "";
    let opt;
    for (var key in data) {
        if (Object.hasOwn(data, key)) {
            // console.log(
            //     "label: " + data[k].label + ", selected: " + data[k].selected,
            // );
            opt = document.createElement("option");
            opt.value = key;
            if ("" !== currentValue && key.startsWith(currentValue)) {
                opt.selected = true;
            }
            opt.label = data[key].label;
            opt.text = data[key].label;
            if (data[key].selected) {
                opt.selected = true;
            }
            select.appendChild(opt);
        }
    }
    select.disabled = false;
}

function respondToFirstDateChange() {
    let suggestUrl = "./recurring/suggest";
    let obj = document.getElementById("ffInput_first_date");
    let select = document.getElementById("ffInput_repetition_type");
    let date = obj.value;
    select.disabled = true;

    // preselected value:
    var preSelected = this.type;
    if (preSelected === "") {
        preSelected = select.value;
    }
    api.get(suggestUrl, {
        params: { date: date, pre_select: preSelected, past: "true" },
    })
        .then(parseRepetitionSuggestions)
        .catch(function () {
            console.error("Could not load repetition suggestions");
            alert("Could not load repetition suggestions. Please enter a valid date.");
        });
}

export { respondToFirstDateChange };
