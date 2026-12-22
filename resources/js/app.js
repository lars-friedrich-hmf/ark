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
