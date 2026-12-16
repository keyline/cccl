import { COLORS, Glyphs, clamp, random } from './glyphs';

const TURN = Math.PI * 2;

/**
 * Rings of words that turn like circles of dancers. The mouse parts them. Press
 * and hold pulls everybody in, and letting go throws them out with squares.
 */
export class Rings {
    constructor(canvas, words, { inner = 34 } = {}) {
        this.canvas = canvas;
        this.pen = canvas.getContext('2d');
        this.words = words;
        this.inner = inner;
        this.zoom = 1;
        this.hole = 0;
        this.centerAt = () => [this.width / 2, this.height / 2];
        this.age = 0; // seconds since the letters began to gather
        this.pull = 0;
        this.speed = 0;
        this.holding = false;
        this.mouse = null;
        this.squares = [];
        this.listen();
        this.resize();
    }

    listen() {
        const place = (event) => {
            const box = this.canvas.getBoundingClientRect();
            return [event.clientX - box.left, event.clientY - box.top];
        };
        const release = () => {
            if (this.holding && this.pull > 0.4) this.burst();
            this.holding = false;
        };

        this.canvas.addEventListener('pointermove', (event) => (this.mouse = place(event)));
        this.canvas.addEventListener('pointerleave', () => (this.mouse = null));
        this.canvas.addEventListener('pointerdown', (event) => {
            if (event.button === 0) this.holding = true;
        });
        // A long press on a phone must not open the picture menu.
        this.canvas.addEventListener('contextmenu', (event) => event.preventDefault());
        window.addEventListener('pointerup', release);
        window.addEventListener('pointercancel', () => (this.holding = false));
    }

    resize() {
        const { clientWidth: width, clientHeight: height } = this.canvas;
        if (!width || !height) return;

        const small = Math.min(width, height) < 600;
        this.density = Math.min(window.devicePixelRatio || 1, small ? 2 : 1.5);
        this.canvas.width = Math.round(width * this.density);
        this.canvas.height = Math.round(height * this.density);
        Object.assign(this, { width, height });

        this.gap = width < 700 ? 25 : 33;
        this.size = width < 700 ? 13 : 16;
        this.glyphs = new Glyphs([...new Set(this.words.join(''))].join(''), [16, 32, 72].map((s) => Math.round(s * this.density)));

        // Enough rings for a center that moves. Rings off the screen are skipped when drawing.
        const reach = Math.hypot(width, height) * 0.8;
        const before = this.rings ?? [];
        this.rings = [];

        for (let i = 0, r = this.inner; r < reach; i++, r += this.gap) {
            const size = this.size * (0.8 + 0.55 * (r / reach));
            const around = TURN * r;
            // Only full sentences. The small rings in the middle take the next one that fits.
            const turns = this.words.map((_, k) => `${this.words[(i + k) % this.words.length]}   `);
            const fits = (text) => text.length * size * 0.74 <= around;
            const word = turns.find(fits) ?? turns.reduce((a, b) => (a.length < b.length ? a : b));
            const copies = Math.max(1, Math.floor(around / (word.length * size * 0.78)));
            const count = copies * word.length;

            this.rings.push({
                r,
                size,
                angle: before[i]?.angle ?? random(i, 3) * TURN,
                speed: (i % 2 ? -1 : 1) * (0.05 + 0.1 * random(i, 5)) * (170 / (r + 90)) * 1.5,
                letters: Array.from({ length: count }, (_, j) => ({
                    letter: word[j % word.length],
                    // One copy in each ring has a logo color. The others are white.
                    color: Math.floor(j / word.length) === i % copies ? 1 + (i % (COLORS.length - 1)) : 0,
                    luck: random(i, j),
                })),
            });
        }
    }

    burst() {
        const [x, y] = this.centerAt();
        for (let i = 0; i < 46; i++) {
            const angle = Math.random() * TURN;
            const speed = 220 + Math.random() * 620;
            this.squares.push({
                x, y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed,
                side: 8 + Math.random() * 26, turn: Math.random() * 6, spin: (Math.random() - 0.5) * 8,
                color: COLORS[1 + (i % 4)], life: 1,
            });
        }
    }

    /** @param {number} seconds since the last frame. 0 draws one still picture. */
    draw(seconds) {
        if (!this.rings) return;
        const { pen, density, zoom, mouse } = this;
        const still = seconds === 0;

        this.age = still ? 9 : this.age + seconds;
        // A spring: it goes past zero on release, so the rings bounce outward.
        this.speed += ((this.holding ? 1 : 0) - this.pull) * 46 * seconds - this.speed * 5.5 * seconds;
        this.pull += this.speed * seconds;

        const [cx, cy] = this.centerAt();
        pen.setTransform(1, 0, 0, 1, 0, 0);
        pen.clearRect(0, 0, this.canvas.width, this.canvas.height);

        const far = Math.hypot(Math.max(cx, this.width - cx), Math.max(cy, this.height - cy)) + 40;

        this.rings.forEach((ring, i) => {
            ring.angle += ring.speed * seconds * (1 + Math.max(0, this.pull) * 9);
            const radius = ring.r * zoom * (1 - 0.4 * this.pull * (1 - 0.35 * (i / this.rings.length)));
            if (radius > far || radius < this.hole - 30 || radius < 4) return;

            pen.setTransform(density, 0, 0, density, cx * density, cy * density);
            pen.globalAlpha = 0.28 * clamp(this.age - 0.6);
            pen.strokeStyle = '#fff';
            pen.lineWidth = 1.4;
            pen.setLineDash([1.4, 10]);
            pen.beginPath();
            pen.arc(0, 0, radius + (this.gap * zoom) / 2, 0, TURN);
            pen.stroke();

            const size = ring.size * Math.min(zoom, 4.5);
            const step = TURN / ring.letters.length;
            // The letters gather from outside, the middle rings first.
            const here = clamp((this.age - i * 0.045) / 1.5);
            const late = (1 - here) ** 3;

            ring.letters.forEach(({ letter, color, luck }, j) => {
                if (letter === ' ') return;
                // A few letters rest for a moment, like dancers who step out of the line.
                if (zoom < 1.4 && !color && luck < 0.07 && Math.sin(this.age * 0.6 + luck * 300) > 0.1) return;

                const angle = ring.angle - j * step + late * (luck - 0.5) * 2.4;
                let r = radius + late * (120 + luck * 320);
                let [dx, dy] = [Math.cos(angle), Math.sin(angle)];
                let x = cx + dx * r;
                let y = cy + dy * r;
                if (x < -30 || y < -30 || x > this.width + 30 || y > this.height + 30) return;

                let shown = color;
                if (mouse) {
                    const away = Math.hypot(x - mouse[0], y - mouse[1]);
                    if (away < 130) {
                        const push = (1 - away / 130) ** 2 * 46;
                        x += ((x - mouse[0]) / (away || 1)) * push;
                        y += ((y - mouse[1]) / (away || 1)) * push;
                        if (push > 8) shown = 2;
                    }
                }

                pen.globalAlpha = here * (0.55 + 0.45 * clamp(radius / 260));
                // Upright at the bottom of the circle.
                pen.setTransform(dy * density, -dx * density, dx * density, dy * density, x * density, y * density);
                this.glyphs.stamp(pen, letter, shown, size);
            });
        });

        this.squares = this.squares.filter((square) => {
            square.life -= seconds * 0.75;
            square.x += square.vx * seconds;
            square.y += square.vy * seconds;
            square.vx *= 1 - 1.4 * seconds;
            square.vy *= 1 - 1.4 * seconds;
            square.turn += square.spin * seconds;

            pen.setTransform(density, 0, 0, density, square.x * density, square.y * density);
            pen.rotate(square.turn);
            pen.globalAlpha = clamp(square.life * 1.6);
            pen.fillStyle = square.color;
            pen.fillRect(-square.side / 2, -square.side / 2, square.side, square.side);
            return square.life > 0;
        });
        pen.globalAlpha = 1;
    }
}
