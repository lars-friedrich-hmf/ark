import Alpine from 'alpinejs';

// The theme itself is applied by a tiny inline script before first paint.
// This component only powers the switch. Without JavaScript the page follows the system.
Alpine.data('themeSwitch', () => ({
    choice: 'auto',

    init() {
        try {
            const stored = localStorage.getItem('ark-theme');
            this.choice = stored === 'light' || stored === 'dark' ? stored : 'auto';
        } catch {
            this.choice = 'auto';
        }
    },

    cycle() {
        this.choice = { auto: 'light', light: 'dark', dark: 'auto' }[this.choice];

        if (this.choice === 'auto') {
            delete document.documentElement.dataset.theme;
        } else {
            document.documentElement.dataset.theme = this.choice;
        }

        try {
            this.choice === 'auto'
                ? localStorage.removeItem('ark-theme')
                : localStorage.setItem('ark-theme', this.choice);
        } catch {
            // Private mode: the choice simply lasts until the page is left.
        }
    },
}));

Alpine.start();

// Everything below is a convenience. Every page works without it.

// "/" jumps into the search, as long as the reader is not typing somewhere.
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    if (event.target instanceof HTMLElement && event.target.closest('input, textarea, select, [contenteditable]')) {
        return;
    }

    const field = [...document.querySelectorAll('[data-search-focus]')].find((input) => input.offsetParent !== null);

    if (field) {
        event.preventDefault();
        field.focus();
        field.select();
    }
});

// Reading view: a thin line shows how far the reader is, the table of contents follows along.
const reading = document.querySelector('[data-reading]');

if (reading) {
    const bar = document.querySelector('[data-reading-progress]');
    const links = [...document.querySelectorAll('[data-toc] a[href^="#"]')];
    const headings = links
        .map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))))
        .filter(Boolean);
    let waiting = false;

    const update = () => {
        waiting = false;

        const distance = reading.offsetHeight - window.innerHeight;
        const done = distance > 0 ? Math.min(1, Math.max(0, (window.scrollY - reading.offsetTop) / distance)) : 0;
        bar?.style.setProperty('--progress', done.toFixed(4));

        if (headings.length === 0) {
            return;
        }

        const line = window.innerHeight * 0.3;
        let current = headings[0];

        for (const heading of headings) {
            if (heading.getBoundingClientRect().top <= line) {
                current = heading;
            }
        }

        for (const link of links) {
            const active = decodeURIComponent(link.hash.slice(1)) === current.id;
            active ? link.setAttribute('aria-current', 'true') : link.removeAttribute('aria-current');
        }
    };

    const schedule = () => {
        if (!waiting) {
            waiting = true;
            requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    update();
}
