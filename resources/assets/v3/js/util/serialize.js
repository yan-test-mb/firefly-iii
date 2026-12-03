/**
 * Encode an object's own enumerable properties as query-string pairs, using brackets for nested keys.
 *
 * @param {object} obj Values to encode; nested objects and arrays are recursively expanded.
 * @param {string} [prefix] Parent key used to qualify nested property names.
 *
 * @returns {string} Ampersand-separated, percent-encoded key/value pairs without a leading question mark.
 */
export default function serialize(obj, prefix) {
    let str = [],
        p;
    for (p in obj) {
        if (Object.hasOwn(obj, p)) {
            let k = prefix ? prefix + "[" + p + "]" : p,
                v = obj[p];
            str.push(
                v !== null && typeof v === "object"
                    ? serialize(v, k)
                    : encodeURIComponent(k) + "=" + encodeURIComponent(v),
            );
        }
    }
    return str.join("&");
}
