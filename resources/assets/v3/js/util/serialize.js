export default function serialize(obj, prefix) {
    let str = [],
        property;
    for (property in obj) {
        if (Object.hasOwn(obj, property)) {
            let key = prefix ? prefix + "[" + property + "]" : property,
                value = obj[property];
            str.push(
                value !== null && typeof value === "object"
                    ? serialize(value, key)
                    : encodeURIComponent(key) + "=" + encodeURIComponent(value),
            );
        }
    }
    return str.join("&");
}
