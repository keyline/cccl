/** The sign-up form, shown as three short steps. Without JavaScript it is one long form. */
export default (start, type, minor) => ({
    step: start,
    last: 3,
    type,
    minor,

    /** True when this step is filled in. If not, the browser points at the first problem. */
    complete() {
        const fields = this.$refs[`step${this.step}`].querySelectorAll('input, textarea');
        const wrong = [...fields].find((field) => !field.checkValidity());

        wrong?.reportValidity();
        return !wrong;
    },

    next() {
        if (this.complete()) this.go(this.step + 1);
    },

    go(step) {
        this.step = step;
        this.$nextTick(() => {
            this.$refs.top.focus({ preventScroll: true });
            this.$refs.top.scrollIntoView({ block: 'start' });
        });
    },

    // The form has "novalidate", because the browser refuses to send when a hidden step is not
    // filled in, and shows nothing. So each step is checked here. Enter goes to the next step.
    send(event) {
        if (this.step < this.last) {
            event.preventDefault();
            this.next();
        } else if (!this.complete()) {
            event.preventDefault();
        }
    },
});
