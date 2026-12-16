import Alpine from 'alpinejs';
import { glowCards, motionButton, watchScroll } from './motion';
import photoField from './photo-field';
import shareLink from './share-link';
import signUp from './sign-up';
import donateBox from './donate-box';

window.Alpine = Alpine;
Alpine.data('photoField', photoField);
Alpine.data('shareLink', shareLink);
Alpine.data('signUp', signUp);
Alpine.data('donateBox', donateBox);
Alpine.data('motionButton', motionButton);
Alpine.data('glowCards', glowCards);
Alpine.start();
watchScroll();

// After a form is sent, show "Please wait…" and ignore a second press.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (event.defaultPrevented) return;

    if (form.dataset.sending) {
        event.preventDefault();
        return;
    }

    form.dataset.sending = 'yes';

    const button = event.submitter;
    if (button?.dataset.wait) {
        button.dataset.label = button.innerHTML;
        button.textContent = button.dataset.wait;
        button.setAttribute('aria-busy', 'true');
    }
});

// The browser's Back button can bring back a page that still says "Please wait…".
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;

    document.querySelectorAll('form[data-sending]').forEach((form) => delete form.dataset.sending);
    document.querySelectorAll('[aria-busy][data-label]').forEach((button) => {
        button.innerHTML = button.dataset.label;
        button.removeAttribute('aria-busy');
    });
});
