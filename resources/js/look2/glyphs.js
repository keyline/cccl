/** The logo colors, and white. Keep the same as resources/css/app.css. */
export const COLORS = ['#ffffff', '#4ab8b2', '#f1b12a', '#e8813c', '#84bd45'];

/**
 * Letters drawn once and then stamped. Stamping a picture thousands of times
 * a second is much faster on a phone than writing text.
 */
export class Glyphs {
    constructor(letters, sizes, colors = COLORS, font = "700 {size}px 'Playfair Display', Georgia, serif") {
        this.sheets = sizes.map((size) => {
            const cell = Math.ceil(size * 1.4);
            const sheet = document.createElement('canvas');
            sheet.width = cell * letters.length;
            sheet.height = cell * colors.length;

            const pen = sheet.getContext('2d');
            pen.font = font.replace('{size}', size);
            pen.textAlign = 'center';
            pen.textBaseline = 'middle';
            colors.forEach((color, row) => {
                pen.fillStyle = color;
                [...letters].forEach((letter, column) => pen.fillText(letter, (column + 0.5) * cell, (row + 0.53) * cell));
            });
            return { size, cell, sheet };
        });
        this.column = new Map([...letters].map((letter, i) => [letter, i]));
    }

    /** Stamps one letter around 0,0. */
    stamp(pen, letter, color, size) {
        const column = this.column.get(letter);
        if (column === undefined) return;

        const { size: drawn, cell, sheet } = this.sheets.find((s) => s.size >= size) ?? this.sheets.at(-1);
        const side = (cell * size) / drawn;
        pen.drawImage(sheet, column * cell, color * cell, cell, cell, -side / 2, -side / 2, side, side);
    }
}

/** The same "random" number for the same input, so nothing jumps between frames. */
export const random = (a, b = 0) => {
    const n = Math.sin(a * 127.1 + b * 311.7) * 43758.5453;
    return n - Math.floor(n);
};

export const clamp = (value, low = 0, high = 1) => Math.min(Math.max(value, low), high);

/** Goes from 0 to 1, softly, while value goes from start to end. */
export const ease = (value, start, end) => {
    const x = clamp((value - start) / (end - start));
    return x * x * (3 - 2 * x);
};
