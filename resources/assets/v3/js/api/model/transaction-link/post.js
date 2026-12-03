import { api } from "../../../boot/axios";

export default class Post {
    /**
     * Create a directed relationship between two transaction journals.
     *
     * @param {number|string} linkTypeId ID of the link type defining the relationship.
     * @param {number|string} inwardId Journal ID on the inward side of the relationship.
     * @param {number|string} outwardId Journal ID on the outward side of the relationship.
     * @param {string|null} [notes] Free-text note stored on the relationship, or null for no note.
     *
     * @returns {Promise<import("axios").AxiosResponse>} Axios response with the created transaction-link resource.
     */
    post(linkTypeId, inwardId, outwardId, notes) {
        // console.log("POST!");
        let url = "/api/v1/transaction-links";
        return api.post(url, {
            link_type_id: parseInt(linkTypeId),
            inward_id: parseInt(inwardId),
            outward_id: parseInt(outwardId),
            notes: notes,
        });
    }
}
