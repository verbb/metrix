// Paths ("/about"), URLs ("https://…") and host names ("example.com/blog") always read left to right.
const LTR_VALUE_PATTERN = /^(?:\/|[a-z][a-z\d+.-]*:\/\/|(?:[a-z\d-]+\.)+[a-z\d-]+(?:[:/?#]|$))/i;

// An unisolated value takes the CP's paragraph direction, so in a right-to-left CP "/about" renders as "about/" and
// "404 Page not found" as "Page not found 404". Paths and URLs are forced to `ltr` (`auto` would turn "/مدونة/post"
// right to left), and other text uses `auto` so it takes the direction of its own first strong character.
export function getValueDirection(value) {
    if (typeof value !== 'string' || value === '') {
        return undefined;
    }

    return LTR_VALUE_PATTERN.test(value) ? 'ltr' : 'auto';
}
