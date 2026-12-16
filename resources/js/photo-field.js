const WORK_SIDE = 2400; // longest side while the person crops, so old phones have enough memory
const SAVED_SIDE = 1200; // the square that is sent. The site shows at most 1000.
const SMALLEST_CROP = 300; // zooming in more than this would look blurry
const MOST_ZOOM = 4;

const between = (low, value, high) => Math.min(Math.max(value, low), high);

function newCanvas(width, height) {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    return canvas;
}

function paint(canvas, ...place) {
    const pen = canvas.getContext('2d');
    pen.imageSmoothingQuality = 'high';
    pen.fillStyle = '#fff';
    pen.fillRect(0, 0, canvas.width, canvas.height);
    pen.drawImage(...place, 0, 0, canvas.width, canvas.height);
}

/** Opens a photo the right way up, at a size that a phone can handle. */
async function open(file) {
    const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, WORK_SIDE / Math.max(image.width, image.height));
    const canvas = newCanvas(Math.max(1, Math.round(image.width * scale)), Math.max(1, Math.round(image.height * scale)));

    paint(canvas, image, 0, 0, image.width, image.height);
    image.close();
    return canvas;
}

/**
 * Choose a photo, move and zoom it inside a square, then send only that square as a small JPG.
 * Phone photos can be over 10 MB, which is slow at a festival and too big for some servers.
 */
export default (current, problemText) => {
    // Kept out of Alpine, which would slow down every move.
    let source = null; // the photo that is in use
    let trying = null; // the photo in the crop box
    let crop = null; // the saved position of the photo in use
    let file = null; // the finished square
    const fingers = new Map();

    return {
        preview: current,
        busy: false,
        picked: false,
        problem: '',
        zoom: 1,
        mostZoom: 1,
        x: 0,
        y: 0,

        async pick(input) {
            const chosen = input.files[0];
            // Closing the phone's photo list without choosing empties the field. Keep the last photo.
            this.keep();
            if (!chosen) return;

            this.busy = true;
            this.problem = '';
            // Stops the form from being sent while the photo is not ready.
            input.setCustomValidity('…');

            try {
                const photo = await open(chosen);
                // Start in the middle. On tall photos start higher, where the face usually is.
                const side = Math.min(photo.width, photo.height);
                this.show(photo, { zoom: 1, x: photo.width / 2, y: side / 2 + (photo.height - side) * 0.2 });
            } catch {
                this.problem = problemText;
            } finally {
                input.setCustomValidity('');
                this.busy = false;
            }
        },

        /** Opens the crop box again for the photo in use. */
        adjust() {
            this.show(source, crop);
        },

        show(photo, place) {
            trying = photo;
            fingers.clear();
            this.mostZoom = between(1, Math.min(photo.width, photo.height) / SMALLEST_CROP, MOST_ZOOM);
            Object.assign(this, place);
            this.$refs.crop.showModal();

            const view = this.$refs.view;
            view.width = view.height = Math.round(view.clientWidth * Math.min(window.devicePixelRatio || 1, 2));
            this.draw();
        },

        /** The side of the square, in pixels of the photo. */
        side() {
            return Math.min(trying.width, trying.height) / this.zoom;
        },

        /** Keeps the square inside the photo, then shows it. */
        draw() {
            const half = this.side() / 2;
            this.x = between(half, this.x, trying.width - half);
            this.y = between(half, this.y, trying.height - half);
            paint(this.$refs.view, trying, this.x - half, this.y - half, half * 2, half * 2);
        },

        setZoom(zoom) {
            this.zoom = between(1, Number(zoom), this.mostZoom);
            this.draw();
        },

        /** Moves the photo by this many pixels on the screen. */
        move(right, down) {
            const scale = this.side() / this.$refs.view.clientWidth;
            this.x -= right * scale;
            this.y -= down * scale;
            this.draw();
        },

        fingerDown(event) {
            event.target.setPointerCapture(event.pointerId);
            fingers.set(event.pointerId, event);
        },

        fingerMove(event) {
            const before = fingers.get(event.pointerId);
            if (!before) return;

            const other = [...fingers.values()].find((finger) => finger.pointerId !== event.pointerId);
            fingers.set(event.pointerId, event);

            if (other) {
                const apart = (finger) => Math.hypot(finger.clientX - other.clientX, finger.clientY - other.clientY);
                this.setZoom(this.zoom * (apart(event) / Math.max(1, apart(before))));
            }
            // With two fingers, each one moves the photo half of the way.
            const part = other ? 2 : 1;
            this.move((event.clientX - before.clientX) / part, (event.clientY - before.clientY) / part);
        },

        fingerUp(event) {
            fingers.delete(event.pointerId);
        },

        /** Arrow keys, plus and minus, for people who use a keyboard. */
        key(event) {
            const step = 16;
            const actions = {
                ArrowLeft: () => this.move(-step, 0),
                ArrowRight: () => this.move(step, 0),
                ArrowUp: () => this.move(0, -step),
                ArrowDown: () => this.move(0, step),
                '+': () => this.setZoom(this.zoom + 0.2),
                '=': () => this.setZoom(this.zoom + 0.2),
                '-': () => this.setZoom(this.zoom - 0.2),
            };
            if (!actions[event.key]) return;

            event.preventDefault();
            actions[event.key]();
        },

        async use() {
            const side = this.side();
            const size = Math.round(Math.min(side, SAVED_SIDE));
            const square = newCanvas(size, size);
            paint(square, trying, this.x - side / 2, this.y - side / 2, side, side);

            const place = { zoom: this.zoom, x: this.x, y: this.y };
            const blob = await new Promise((done) => square.toBlob(done, 'image/jpeg', 0.85));
            this.$refs.crop.close();

            if (!blob) {
                this.problem = problemText;
                return;
            }

            [source, crop, file] = [trying, place, new File([blob], 'photo.jpg', { type: 'image/jpeg' })];
            this.keep();

            if (this.preview?.startsWith('blob:')) URL.revokeObjectURL(this.preview);
            this.preview = URL.createObjectURL(file);
            this.picked = true;
            this.problem = '';
        },

        /** Puts the finished square, or nothing, in the form. */
        keep() {
            const box = new DataTransfer();
            if (file) box.items.add(file);
            this.$refs.input.files = box.files;
        },
    };
};
