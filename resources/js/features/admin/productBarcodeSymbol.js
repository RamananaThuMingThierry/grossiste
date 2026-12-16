const retailFormats = new Map([
    ["EAN13", { format: "EAN-13", length: 13, leftDigits: 6 }],
    ["EAN8", { format: "EAN-8", length: 8, leftDigits: 4 }],
    ["UPCA", { format: "UPC-A", length: 12, leftDigits: 6 }],
]);

const eanLeftPatterns = [
    "0001101", "0011001", "0010011", "0111101", "0100011",
    "0110001", "0101111", "0111011", "0110111", "0001011",
];
const eanRightPatterns = eanLeftPatterns.map((pattern) => pattern.replace(/[01]/g, (bit) => bit === "0" ? "1" : "0"));
const eanEvenPatterns = eanRightPatterns.map((pattern) => [...pattern].reverse().join(""));
const ean13Parity = [
    "LLLLLL", "LLGLGG", "LLGGLG", "LLGGGL", "LGLLGG",
    "LGGLLG", "LGGGLL", "LGLGLG", "LGLGGL", "LGGLGL",
];

// ISO/IEC 15417 codeword widths, alternating bars and spaces.
const code128Widths = [
    "212222", "222122", "222221", "121223", "121322", "131222", "122213", "122312", "132212", "221213",
    "221312", "231212", "112232", "122132", "122231", "113222", "123122", "123221", "223211", "221132",
    "221231", "213212", "223112", "312131", "311222", "321122", "321221", "312212", "322112", "322211",
    "212123", "212321", "232121", "111323", "131123", "131321", "112313", "132113", "132311", "211313",
    "231113", "231311", "112133", "112331", "132131", "113123", "113321", "133121", "313121", "211331",
    "231131", "213113", "213311", "213131", "311123", "311321", "331121", "312113", "312311", "332111",
    "314111", "221411", "431111", "111224", "111422", "121124", "121421", "141122", "141221", "112214",
    "112412", "122114", "122411", "142112", "142211", "241211", "221114", "413111", "241112", "134111",
    "111242", "121142", "121241", "114212", "124112", "124211", "411212", "421112", "421211", "212141",
    "214121", "412121", "111143", "111341", "131141", "114113", "114311", "411113", "411311", "113141",
    "114131", "311141", "411131", "211412", "211214", "211232", "2331112",
];
const code128Patterns = code128Widths.map((widths) => Array.from(widths, (width, index) =>
    (index % 2 === 0 ? "1" : "0").repeat(Number(width)),
).join(""));

function hasValidRetailChecksum(value, length) {
    if (value.length !== length || /[^0-9]/.test(value)) return false;

    const sum = [...value].reverse().reduce((total, digit, index) =>
        total + Number(digit) * (index % 2 === 0 ? 1 : 3), 0);

    return sum % 10 === 0;
}

function encodeRetail(value, { format, length, leftDigits }) {
    const data = length === 13 ? value.slice(1) : value;
    const parity = length === 13 ? ean13Parity[value[0]] : "L".repeat(leftDigits);
    const left = Array.from(data.slice(0, leftDigits), (digit, index) =>
        parity[index] === "G" ? eanEvenPatterns[digit] : eanLeftPatterns[digit],
    ).join("");
    const right = Array.from(data.slice(leftDigits), (digit) => eanRightPatterns[digit]).join("");

    return { format, modules: `101${left}01010${right}101`, retail: true };
}

function encodeCode128(value) {
    if (!value || /[^\x20-\x7e]/.test(value)) return null;

    let codewords;
    if (value.length >= 4 && !/[^0-9]/.test(value)) {
        const startsWithSingleDigit = value.length % 2 === 1;
        const pairs = value.slice(startsWithSingleDigit ? 1 : 0).match(/../g).map(Number);
        const start = startsWithSingleDigit ? [104, value.charCodeAt(0) - 32, 99] : [105];
        codewords = [...start, ...pairs];
    } else {
        codewords = [104, ...Array.from(value, (character) => character.charCodeAt(0) - 32)];
    }

    const checksum = codewords.reduce((total, codeword, index) => total + codeword * Math.max(index, 1), 0) % 103;
    const modules = [...codewords, checksum, 106].map((codeword) => code128Patterns[codeword]).join("");

    return { format: "Code 128", modules, retail: false };
}

export function productBarcodeSymbol(value, type) {
    const normalizedType = type?.toUpperCase().replace(/[\s-]/g, "");
    const retail = retailFormats.get(normalizedType);

    return retail && hasValidRetailChecksum(value, retail.length)
        ? encodeRetail(value, retail)
        : encodeCode128(value);
}
