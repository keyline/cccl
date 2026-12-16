/** The "Stop motion" button. The choice is remembered on this device. */
export const motionButton = () => ({
    still: document.documentElement.classList.contains('still'),

    toggle() {
        this.still = !this.still;
        document.documentElement.classList.toggle('still', this.still);
        try {
            localStorage.setItem('motion', this.still ? 'off' : 'on');
        } catch {
            // Private browsing can block this. The button still works on this page.
        }
    },
});

/** The light on the event cards follows the mouse. Phones do not need this. */
export const glowCards = () => ({
    follow(event) {
        const card = event.target.closest('.glow-card');
        if (!card || event.pointerType === 'touch') return;

        const box = card.getBoundingClientRect();
        card.style.setProperty('--light-x', `${event.clientX - box.left}px`);
        card.style.setProperty('--light-y', `${event.clientY - box.top}px`);
    },
});

/** Cards appear as they come into view, and the background rests while it is off screen. */
export function watchScroll() {
    const appear = new IntersectionObserver(
        (entries) => {
            entries
                .filter((entry) => entry.isIntersecting)
                .forEach((entry, i) => {
                    entry.target.style.setProperty('--wait', `${Math.min(i, 5) * 70}ms`);
                    entry.target.classList.add('appeared');
                    appear.unobserve(entry.target);
                });
        },
        { rootMargin: '0px 0px -5% 0px' },
    );
    document.querySelectorAll('.appear').forEach((element) => appear.observe(element));

    const rest = new IntersectionObserver((entries) => {
        entries.forEach((entry) => entry.target.classList.toggle('resting', !entry.isIntersecting));
    });
    document.querySelectorAll('.dancing-squares').forEach((element) => rest.observe(element));
}
