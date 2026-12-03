import { api } from "../../../boot/axios";

export default class Post {
    /**
     * Run the post helper.
     *
     * @param {*} linkTypeId Link type ID.
     * @param {*} inwardId Inward ID.
     * @param {*} outwardId Outward ID.
     * @param {*} notes Notes.
     *
     * @returns {*} The result of this call.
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
