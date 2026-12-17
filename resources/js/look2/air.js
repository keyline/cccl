import { COLORS, clamp, random } from './glyphs';

const TURN = Math.PI * 2;

/** Big, see-through squares: [left, top, side, color, seconds for one drift]. They stay at the edges. */
const SQUARES = [
    [0.95, 0.17, 0.2, 1, 19],
    [0.92, 0.5, 0.1, 2, 23],
    [0.93, 0.86, 0.24, 2, 26],
    [0.74, 0.95, 0.13, 3, 21],
    [0, 0.01, 0.14, 4, 24],
    [0.05, 0.98, 0.15, 1, 28],
];

/**
 * The light background behind the first words. The rings of dancers go on here as
 * rings of soft dots, with small squares that walk along them. Near words, all of it fades.
 */
export class Air {
    constructor(canvas, centerAt) {
        this.canvas = canvas;
        this.panel = canvas.parentElement;
        this.pen = canvas.getContext('2d');
        this.centerAt = centerAt;
        this.time = 0;
        this.mouse = null;
        this.near = 0; // 1 while the mouse is here

        this.panel.addEventListener('pointermove', (event) => {
            if (event.pointerType !== 'mouse') return;
            const box = this.panel.getBoundingClientRect();
            this.mouse = [event.clientX - box.left, event.clientY - box.top];
            this.over = true;
        });
        this.panel.addEventListener('pointerleave', () => (this.over = false));
        this.resize();
    }

    resize() {
        const { clientWidth: width, clientHeight: height } = this.canvas;
        if (!width || !height) return;

        this.density = Math.min(window.devicePixelRatio || 1, 2);
        this.canvas.width = Math.round(width * this.density);
        this.canvas.height = Math.round(height * this.density);
        Object.assign(this, { width, height, gap: width < 700 ? 30 : 42 });
        this.findWords();
    }

    /** Where the lines of text are, so the dots can make room for them. */
    findWords() {
        const box = this.panel.getBoundingClientRect();
        const range = document.createRange();
        this.words = [...this.panel.querySelectorAll('h1, p')].flatMap((element) => {
            range.selectNodeContents(element);
            return [...range.getClientRects()].map((r) => [r.left - box.left, r.top - box.top, r.right - box.left, r.bottom - box.top]);
        });
    }

    /** 0 on a word, 1 when there is enough room. */
    room(x, y) {
        let nearest = 48;
        for (const [left, top, right, bottom] of this.words) {
            nearest = Math.min(nearest, Math.hypot(Math.max(left - x, 0, x - right), Math.max(top - y, 0, y - bottom)));
        }
        return clamp((nearest - 6) / 42);
    }

    square(x, y, side, turn, color, alpha) {
        const { pen, density } = this;
        pen.setTransform(density, 0, 0, density, x * density, y * density);
        pen.rotate(turn);
        pen.globalAlpha = alpha;
        pen.fillStyle = COLORS[color];
        pen.fillRect(-side / 2, -side / 2, side, side);
    }

    /** @param {number} seconds since the last frame. 0 draws one still picture. */
    draw(seconds) {
        if (!this.width) return;
        const { pen, density, width, height, gap, mouse } = this;
        this.time += seconds;
        this.near += ((this.over ? 1 : 0) - this.near) * Math.min(1, seconds * 6);

        pen.setTransform(1, 0, 0, 1, 0, 0);
        pen.clearRect(0, 0, this.canvas.width, this.canvas.height);

        const unit = Math.min(width, height);
        SQUARES.forEach(([left, top, side, color, slow], i) => {
            const swing = (this.time / slow) * TURN + i * 2;
            this.square(left * width + Math.sin(swing) * 26, top * height + Math.cos(swing * 0.8) * 22, side * unit, Math.sin(swing * 0.7) * 0.45, color, 0.15);
        });

        const [cx, cy] = this.centerAt();
        const far = Math.hypot(Math.max(cx, width - cx), Math.max(cy, height - cy));
        // The center is outside, so the rings begin where the panel begins.
        const first = Math.ceil(Math.hypot(Math.max(0, cx - width), Math.max(0, -cy)) / gap);

        for (let i = Math.max(1, first); i * gap < far; i++) {
            const radius = i * gap;
            const count = Math.round((TURN * radius) / (gap * 0.5));
            const angle = random(i, 7) * TURN + this.time * (i % 2 ? -1 : 1) * (9 / radius);
            // A soft wave of light goes outward through the rings.
            const wave = Math.max(0, Math.sin(this.time * 0.9 - (i - first) * 0.55)) ** 3;

            for (let j = 0; j < count; j++) {
                let x = cx + Math.cos(angle + (j / count) * TURN) * radius;
                let y = cy + Math.sin(angle + (j / count) * TURN) * radius;
                if (x < -10 || y < -10 || x > width + 10 || y > height + 10) continue;

                const room = this.room(x, y);
                if (!room) continue;

                let close = 0;
                if (mouse && this.near > 0.01) {
                    const away = Math.hypot(x - mouse[0], y - mouse[1]);
                    close = clamp(1 - away / 150) * this.near;
                    x += ((x - mouse[0]) / (away || 1)) * close * 22;
                    y += ((y - mouse[1]) / (away || 1)) * close * 22;
                }

                // Now and then there is a dancer between the dots.
                if (random(i, j) < 0.05) {
                    this.square(x, y, 11 + close * 6, this.time * 0.5 + j, 1 + ((i + j) % 4), room * 0.75);
                } else {
                    const dot = 2.6 + wave * 1.6 + close * 3;
                    this.square(x, y, dot, 0.4, 1, room * (0.4 + wave * 0.35 + close * 0.25));
                }
            }
        }
        pen.globalAlpha = 1;
    }
}
