/**
 * Read a value stored under a handle. A plain lookup also finds inherited members, so a view called `map` or a source
 * called `constructor` would get a built-in function instead of nothing.
 */
export const getOwn = (map, key) => {
    return map && Object.hasOwn(map, key) ? map[key] : undefined;
};
