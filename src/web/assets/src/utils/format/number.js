const THOUSAND = 1000;
const HUNDRED_THOUSAND = 100000;
const MILLION = 1000000;
const HUNDRED_MILLION = 100000000;
const BILLION = 1000000000;
const HUNDRED_BILLION = 100000000000;
const TRILLION = 1000000000000;
const HUNDRED_TRILLION = 100000000000000;

const numberFormat = Intl.NumberFormat('en-US');

export function numberShortFormat(num) {
    // Averages, and amounts added together here, can carry up to 16 decimals. Keep three, as the long format does, or
    // three digits below 1 so that a small rate isn't shown as 0.
    if (typeof num === 'number' && num < THOUSAND) {
        num = Math.abs(num) < 1 ? Number(num.toPrecision(3)) : Math.round(num * 1000) / 1000;
    }

    if (num >= THOUSAND && num < MILLION) {
        const thousands = num / THOUSAND;

        if (thousands === Math.floor(thousands) || num >= HUNDRED_THOUSAND) {
            return `${Math.floor(thousands)}k`;
        }

        return `${Math.floor(thousands * 10) / 10}k`;
    }

    if (num >= MILLION && num < BILLION) {
        const millions = num / MILLION;

        if (millions === Math.floor(millions) || num >= HUNDRED_MILLION) {
            return `${Math.floor(millions)}M`;
        }

        return `${Math.floor(millions * 10) / 10}M`;
    }

    if (num >= BILLION && num < TRILLION) {
        const billions = num / BILLION;

        if (billions === Math.floor(billions) || num >= HUNDRED_BILLION) {
            return `${Math.floor(billions)}B`;
        }

        return `${Math.floor(billions * 10) / 10}B`;
    }

    if (num >= TRILLION) {
        const trillions = num / TRILLION;

        if (trillions === Math.floor(trillions) || num >= HUNDRED_TRILLION) {
            return `${Math.floor(trillions)}T`;
        }

        return `${Math.floor(trillions * 10) / 10}T`;
    }

    return num.toString();
}

export function numberLongFormat(num) {
    return numberFormat.format(num);
}
