import { COLORS, Glyphs, clamp, random } from './glyphs';

const BEATS = 1.75; // steps in a second

/**
 * A line of dancers who hold hands, made only of letters. The dancers are drawn
 * as small shapes nobody sees, and every letter asks: "is there a dancer here?"
 */
export class Dancers {
    constructor(canvas, words) {
        this.canvas = canvas;
        this.pen = canvas.getContext('2d');
        this.words = words;
        this.stage = document.createElement('canvas');
        this.shape = this.stage.getContext('2d', { willReadFrequently: true });
        this.time = 0;
        this.joined = 1; // how many dancers are in the line
        this.shown = []; // how far each one has come in, from 0 to 1
        this.resize();
    }

    resize() {
        const { clientWidth: width, clientHeight: height } = this.canvas;
        if (!width || !height) return;

        const small = width < 700;
        this.density = Math.min(window.devicePixelRatio || 1, small ? 2 : 1.5);
        this.canvas.width = Math.round(width * this.density);
        this.canvas.height = Math.round(height * this.density);

        this.cellX = small ? 6.5 : 9;
        this.cellY = small ? 8.5 : 12;
        this.columns = Math.ceil(width / this.cellX);
        this.rows = Math.ceil(height / this.cellY);
        this.stage.width = this.columns;
        this.stage.height = this.rows;
        this.glyphs = new Glyphs([...new Set(this.words.replaceAll(' ', ''))].join(''), [Math.round((small ? 9.5 : 13) * this.density)]);
        this.letterSize = (small ? 9.5 : 13) * this.density;
        this.count = small ? 3 : width < 1150 ? 5 : 7;
        Object.assign(this, { width, height });

        // The quiet letters behind the dancers never move, so draw them once.
        this.floor = document.createElement('canvas');
        this.floor.width = this.canvas.width;
        this.floor.height = this.canvas.height;
        const pen = this.floor.getContext('2d');
        for (let row = 0; row < this.rows; row++) {
            for (let column = 0; column < this.columns; column++) {
                // Fewer letters near the top, so they seem to rise from the floor.
                if (random(column, row) > (row / this.rows) * 0.95 + 0.04) continue;
                pen.globalAlpha = 0.05 + 0.13 * random(row, column);
                this.put(pen, column, row, 0);
            }
        }
    }

    letter(column, row) {
        return this.words[(column + row * 7) % this.words.length];
    }

    put(pen, column, row, color) {
        pen.setTransform(1, 0, 0, 1, (column + 0.5) * this.cellX * this.density, (row + 0.5) * this.cellY * this.density);
        this.glyphs.stamp(pen, this.letter(column, row), color, this.letterSize);
    }

    /** Draws one dancer as a solid shape, in real pixels. The stage is scaled to fit. */
    figure(x, floor, tall, beat, color, left, right) {
        const pen = this.shape;
        const step = Math.sin(beat * Math.PI);
        const hop = Math.abs(step) * tall * 0.045;
        const hip = floor - tall * 0.46 - hop;
        const neck = hip - tall * 0.3;
        const lean = step * tall * 0.02;
        const line = (width, ...points) => {
            pen.lineWidth = tall * width;
            pen.beginPath();
            points.forEach(([px, py], i) => (i ? pen.lineTo(px, py) : pen.moveTo(px, py)));
            pen.stroke();
        };

        pen.strokeStyle = pen.fillStyle = color;
        pen.lineCap = pen.lineJoin = 'round';

        pen.beginPath();
        pen.arc(x + lean * 1.6, neck - tall * 0.115, tall * 0.082, 0, 7);
        pen.fill();

        // Body: wide at the shoulders.
        pen.beginPath();
        pen.moveTo(x + lean - tall * 0.11, neck);
        pen.lineTo(x + lean + tall * 0.11, neck);
        pen.lineTo(x + tall * 0.075, hip + tall * 0.03);
        pen.lineTo(x - tall * 0.075, hip + tall * 0.03);
        pen.closePath();
        pen.lineWidth = tall * 0.03;
        pen.fill();
        pen.stroke();

        // One leg stands. The other one kicks forward, then they change.
        const kick = Math.max(0, step);
        const other = Math.max(0, -step);
        for (const [side, lift] of [[-1, kick], [1, other]]) {
            const foot = [x + side * tall * (0.075 + 0.2 * lift), floor - lift * tall * 0.17];
            const knee = [x + side * tall * (0.075 + 0.15 * lift), (hip + floor) / 2 - lift * tall * 0.08];
            line(0.075, [x + side * tall * 0.045, hip], knee, foot, [foot[0] + side * tall * 0.05, foot[1]]);
        }

        for (const [side, hand] of [[-1, left], [1, right]]) {
            const shoulder = [x + lean + side * tall * 0.11, neck + tall * 0.02];
            line(0.052, shoulder, [(shoulder[0] + hand[0]) / 2, Math.max(shoulder[1], hand[1]) + tall * 0.03], hand);
        }
    }

    draw(seconds) {
        if (!this.width) return;
        this.time += seconds;
        const { pen, shape, density } = this;
        const beat = this.time * BEATS;

        shape.setTransform(1, 0, 0, 1, 0, 0);
        shape.clearRect(0, 0, this.columns, this.rows);
        shape.setTransform(1 / this.cellX, 0, 0, 1 / this.cellY, 0, 0);

        const gap = this.width / (this.count + (this.width < 700 ? 0.1 : 0.4));
        const tall = Math.min(this.height * 0.86, gap * (this.width < 700 ? 2.6 : 2.2));
        const floor = this.height * 0.97;
        const sway = Math.sin(beat * Math.PI * 0.5) * gap * 0.08;
        // They come in from the middle: the middle first, then both sides.
        const order = Array.from({ length: this.count }, (_, i) => i).sort((a, b) => Math.abs(a - (this.count - 1) / 2) - Math.abs(b - (this.count - 1) / 2));

        order.forEach((place, turn) => {
            const target = turn < Math.round(this.joined) ? 1 : 0;
            const now = this.shown[place] ?? (turn === 0 ? 1 : 0);
            this.shown[place] = seconds ? now + (target - now) * (1 - Math.exp(-5 * seconds)) : target;
        });

        const at = (i) => this.width / 2 + (i - (this.count - 1) / 2) * gap + sway;
        for (let i = 0; i < this.count; i++) {
            const here = this.shown[i];
            if (here < 0.02) continue;

            // Hands meet between two dancers, and go up together on every second beat.
            const size = tall * (0.5 + 0.5 * here);
            const up = (0.5 + 0.5 * Math.sin(beat * Math.PI - 0.6)) * 0.16;
            const hand = (side) => {
                const friend = this.shown[i + side] ?? 0;
                const reach = friend > 0.5 ? gap / 2 : size * 0.3;
                const height = friend > 0.5 ? 0.6 + up * 0.6 : 0.78 + up;
                return [at(i) + side * reach, floor - tall * height * (0.5 + 0.5 * here)];
            };
            shape.globalAlpha = clamp(here * 1.3);
            this.figure(at(i), floor + (1 - here) * tall * 0.6, size, beat, COLORS[1 + (i % 4)], hand(-1), hand(1));
        }
        shape.globalAlpha = 1;

        pen.setTransform(1, 0, 0, 1, 0, 0);
        pen.clearRect(0, 0, this.canvas.width, this.canvas.height);
        pen.globalAlpha = 1;
        pen.drawImage(this.floor, 0, 0);

        const pixels = shape.getImageData(0, 0, this.columns, this.rows).data;
        const blues = COLORS.map((color) => [1, 3, 5].map((i) => parseInt(color.slice(i, i + 2), 16)));
        for (let row = 0; row < this.rows; row++) {
            for (let column = 0; column < this.columns; column++) {
                const at = (row * this.columns + column) * 4;
                const cover = pixels[at + 3] / 255;
                if (cover < 0.3) continue;

                let color = 1;
                let best = Infinity;
                for (let c = 1; c < blues.length; c++) {
                    const away = Math.abs(blues[c][0] - pixels[at]) + Math.abs(blues[c][1] - pixels[at + 1]) + Math.abs(blues[c][2] - pixels[at + 2]);
                    if (away < best) [best, color] = [away, c];
                }
                // A few white letters make the dancers sparkle.
                const sparkle = random(column + Math.floor(this.time * 4) * 13, row) > 0.965;
                pen.globalAlpha = clamp(cover * 1.1);
                this.put(pen, column, row, sparkle ? 0 : color);
            }
        }
        pen.setTransform(density, 0, 0, density, 0, 0);
        pen.globalAlpha = 1;
    }
}
