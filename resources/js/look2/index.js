import { Air } from './air';
import { clamp, ease } from './glyphs';
import { Dancers } from './dancers';
import { Rings } from './rings';

/** Runs the second look of the landing page (resources/views/public/look-2.blade.php). */
const root = document.documentElement;
const find = (name) => document.querySelector(`[data-look="${name}"]`);
const lessMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

const hero = { scene: find('hero'), canvas: find('hero-rings'), panel: find('panel'), air: find('air'), photo: find('photo'), words: find('photo-words'), hint: find('hint') };
const program = { scene: find('program'), paper: find('paper') };
const steps = { scene: find('steps'), canvas: find('dancers'), items: [...document.querySelectorAll('[data-look="step"]')] };
const why = { words: [...document.querySelectorAll('[data-look="word"]')] };
const squares = [...document.querySelectorAll('[data-look="fact"]')];
const finale = { canvas: find('end-rings') };

const PHRASES = ['DANCE FOR THE CHILDREN', 'HAND IN HAND', 'SHOW UP', 'GIVE BACK', 'JOIN THE CIRCLE'];

/** How far a tall, pinned scene has been scrolled, from 0 to 1. */
const through = (scene) => clamp(-scene.getBoundingClientRect().top / Math.max(1, scene.offsetHeight - window.innerHeight));
/** How far an element has come up the screen: 0 at the bottom, 1 at the given height. */
const risen = (element, end = 0.3) => clamp((window.innerHeight - element.getBoundingClientRect().top) / (window.innerHeight * (1 - end)));

// Fonts first, because the letters are drawn only once.
await document.fonts.load("700 32px 'Playfair Display'").catch(() => {});

const heroRings = new Rings(hero.canvas, PHRASES);
const endRings = new Rings(finale.canvas, PHRASES, { inner: Math.min(finale.canvas.clientWidth * 0.46, 290) });
const dancers = new Dancers(steps.canvas, 'DANCE FOR THE CHILDREN HAND IN HAND ');

// A phone held sideways is too low for the pinned scenes, so it gets the still page too.
const tooLow = window.matchMedia('(max-height: 30rem)');
const isCalm = () => root.classList.contains('still') || lessMotion.matches || tooLow.matches;
let calm = isCalm();
let progress = 0;

heroRings.centerAt = () => {
    const { width, height } = heroRings;
    const beside = hero.panel.offsetWidth < width * 0.7;
    const [x, y] = beside ? [width * 0.75, height / 2] : [width / 2, (height - hero.panel.offsetHeight) / 2 + 28];
    const move = ease(progress, 0.04, 0.42);
    return [x + (width / 2 - x) * move, y + (height / 2 - y) * move];
};

// The dots have the same center as the rings of words, seen from inside the panel.
const air = new Air(hero.air, () => {
    const { width, height } = heroRings;
    const { offsetLeft, offsetTop, offsetWidth, offsetHeight } = hero.panel;
    return offsetWidth < width * 0.7 ? [width * 0.75 - offsetLeft, height / 2 - offsetTop] : [width / 2, (height - offsetHeight) / 2 + 28 - offsetTop];
});

function drawHero(seconds) {
    progress = calm ? 0 : through(hero.scene);
    const { width, height } = heroRings;
    const leave = ease(progress, 0.02, 0.34);
    const beside = hero.panel.offsetWidth < width * 0.7;

    hero.panel.style.transform = leave ? (beside ? `translateX(${-102 * leave}%)` : `translateY(${102 * leave}%)`) : '';
    hero.panel.inert = leave > 0.9;
    if (leave < 1) air.draw(seconds);
    hero.hint.style.opacity = clamp(1 - progress * 14);

    heroRings.zoom = 1 + 5.5 * ease(progress, 0.05, 0.85);
    heroRings.hole = calm ? 0 : ease(progress, 0.32, 0.74) * Math.hypot(width, height) * 0.52;

    if (calm) {
        hero.photo.style.clipPath = hero.photo.style.visibility = '';
        hero.words.style.opacity = hero.words.style.transform = '';
        hero.photo.style.setProperty('--near', 0);
    } else {
        const full = heroRings.hole >= Math.hypot(width, height) * 0.515;
        const [x, y] = heroRings.centerAt();
        hero.photo.style.visibility = heroRings.hole > 1 ? 'visible' : 'hidden';
        hero.photo.style.clipPath = full ? 'none' : `circle(${heroRings.hole}px at ${x}px ${y}px)`;
        hero.photo.style.setProperty('--near', 1 - ease(progress, 0.42, 0.86));

        const read = ease(progress, 0.7, 0.84);
        hero.words.style.opacity = read;
        hero.words.style.transform = `translateY(${(1 - read) * 40}px)`;
        if (full) return;
    }
    heroRings.draw(seconds);

    const { holding, pull } = heroRings;
    hero.hint.textContent = holding ? (pull > 0.75 ? hero.hint.dataset.release : hero.hint.dataset.keep) : hero.hint.dataset.start;
}

function drawProgram() {
    // The paper comes out line by line, like from a small printer.
    const out = calm ? 1 : Math.round(clamp((risen(program.scene, 0) - 0.3) / 0.62) * 26) / 26;
    program.paper.style.transform = out === 1 ? '' : `translateY(${(out - 1) * 100}%)`;
}

function drawSteps(seconds) {
    const far = calm ? 1 : through(steps.scene);
    const now = Math.min(steps.items.length - 1, Math.floor(far * steps.items.length));
    steps.items.forEach((item, i) => {
        item.classList.toggle('is-now', i === now);
        item.classList.toggle('is-past', i < now);
    });
    dancers.joined = now === 0 ? 1 : now === 1 ? Math.min(3, dancers.count - 1) : dancers.count;
    dancers.draw(seconds);
}

function drawWhy() {
    const { top, height } = why.words[0].parentElement.getBoundingClientRect();
    const far = (window.innerHeight * 0.82 - top) / (height + window.innerHeight * 0.25);
    why.words.forEach((word, i) => word.style.setProperty('--on', calm ? 1 : clamp(far * why.words.length - i)));
}

function drawFacts() {
    squares.forEach((square, i) => square.style.setProperty('--late', calm ? 0 : 1 - ease(risen(square, 0.45), 0.1 + i * 0.1, 0.9)));
}

const scenes = [
    [hero.scene, drawHero],
    [program.scene, drawProgram],
    [steps.scene, drawSteps],
    [why.words[0].parentElement, drawWhy],
    [squares[0].parentElement, drawFacts],
    [finale.canvas, (seconds) => endRings.draw(seconds)],
];

// Work only on what is on the screen, to save the battery.
const visible = new Set();
const watcher = new IntersectionObserver((entries) => {
    entries.forEach(({ target, isIntersecting }) => (isIntersecting ? visible.add(target) : visible.delete(target)));
    if (calm) drawAll();
});
scenes.forEach(([element]) => watcher.observe(element));

function drawAll(seconds = 0) {
    scenes.forEach(([element, draw]) => visible.has(element) && draw(seconds));
}

let last = 0;
let running = 0;
function frame(now) {
    // After a pause (another tab), go on from the same place instead of jumping.
    drawAll(Math.min(0.05, (now - last) / 1000));
    last = now;
    running = requestAnimationFrame(frame);
}

function start() {
    calm = isCalm();
    root.classList.toggle('calm', calm);
    cancelAnimationFrame(running);

    [heroRings, air, endRings, dancers].forEach((picture) => picture.resize());
    if (calm) {
        scenes.forEach(([, draw]) => draw(0));
    } else {
        last = performance.now();
        running = requestAnimationFrame(frame);
    }
}

// "Press and hold" goes with the mouse.
hero.canvas.addEventListener('pointermove', (event) => {
    if (event.pointerType !== 'mouse') return;
    const box = hero.canvas.getBoundingClientRect();
    hero.hint.classList.add('with-mouse');
    hero.hint.style.translate = `calc(${event.clientX - box.left}px - 50%) ${event.clientY - box.top + 26}px`;
});

let size = [window.innerWidth, window.innerHeight];
window.addEventListener('resize', () => {
    // On phones the address bar hides while scrolling. That is not a real change.
    const [width, height] = [window.innerWidth, window.innerHeight];
    if (width === size[0] && Math.abs(height - size[1]) < 130) return;
    size = [width, height];
    endRings.inner = Math.min(finale.canvas.clientWidth * 0.46, 290);
    start();
});

let wasCalm = calm;
new MutationObserver(() => {
    if (isCalm() !== wasCalm) {
        wasCalm = isCalm();
        start();
    }
}).observe(root, { attributeFilter: ['class'] });
[lessMotion, tooLow].forEach((query) => query.addEventListener('change', start));

start();
