import Get from "../../../api/model/link-type/get.js";

/**
 * Load available relationship types for linking transaction journals.
 *
 * @returns {Promise<object[]>} Resolves to link type records containing the ID, name, inward and outward labels, and editability flag.
 */
export function loadLinkTypes() {
    let params = {
        page: 1,
        limit: 1337,
    };
    let getter = new Get();
    return getter.list(params).then((response) => {
        let set = [];
        for (let i in response.data.data) {
            if (Object.hasOwn(response.data.data, i)) {
                let current = response.data.data[i];
                let entry = {
                    id: current.id,
                    name: current.attributes.name,
                    inward: current.attributes.inward,
                    outward: current.attributes.outward,
                    editable: current.attributes.editable,
                };
                set.push(entry);
            }
        }
        return set;
    });
}
