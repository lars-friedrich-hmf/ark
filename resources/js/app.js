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

// The answer of the language model, shown while it is written. Text from the model is
// escaped before the few supported markings (bold, lists, source numbers) become elements.
Alpine.data('aiAnswer', (url) => ({
    text: '',
    stage: 'search',
    sources: [],
    busy: false,
    done: false,
    failure: null,
    stream: null,

    init() {
        this.start();
    },

    start() {
        this.stream?.close();
        Object.assign(this, { text: '', stage: 'search', sources: [], busy: true, done: false, failure: null });

        const stream = new EventSource(url);
        const read = (event) => JSON.parse(event.data);
        const stop = (failure = null) => {
            stream.close();
            this.busy = false;
            this.failure = failure;
            this.done = failure === null;
        };

        stream.addEventListener('stage', (event) => (this.stage = read(event)));
        stream.addEventListener('sources', (event) => (this.sources = read(event)));
        stream.addEventListener('delta', (event) => (this.text += read(event)));
        stream.addEventListener('done', () => stop());
        stream.addEventListener('failed', (event) => stop(read(event)));
        // The connection broke, or the server refused: never reconnect on its own.
        stream.onerror = () => this.busy && stop(this.text === '' ? 'unavailable' : 'error');
        this.stream = stream;
    },

    get cited() {
        const numbers = new Set([...this.text.matchAll(/\[(\d+)\]/g)].map((match) => Number(match[1])));

        return this.sources.filter((source) => numbers.has(source.number));
    },

    get html() {
        const escape = (value) => value.replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);
        const known = new Map(this.sources.map((source) => [source.number, source]));
        const inline = (value) => escape(value)
            .replace(/`([^`]+)`/g, '<code>$1</code>')
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            // A number without a passage behind it is dropped, together with the space before it.
            .replace(/\s*\[(\d+)\]/g, (whole, number) => {
                const source = known.get(Number(number));

                return source ? ` <a class="cite" href="${escape(source.url)}" target="_blank" rel="noopener" title="${escape(source.title)}">${number}</a>` : '';
            });

        let html = '';
        let list = null;
        const close = () => {
            html += list ? `</${list}>` : '';
            list = null;
        };

        let code = null;

        for (const raw of this.text.split('\n')) {
            // A fenced block is shown as written. While the answer is still arriving it may be open.
            if (raw.trim().startsWith('```')) {
                html += code === null ? '' : `<pre><code>${escape(code.join('\n'))}</code></pre>`;
                code = code === null ? [] : null;
                continue;
            }
            if (code !== null) {
                code.push(raw.replace(/^ {1,3}/, ''));
                continue;
            }

            const line = raw.trim().replace(/^#{1,6}\s+/, '');
            const item = line.match(/^(?:[-*•]|(\d+)[.)])\s+(.*)$/);

            if (item) {
                const kind = item[1] ? 'ol' : 'ul';
                if (list !== kind) {
                    close();
                    // A list interrupted by a code block goes on with its own number.
                    html += item[1] ? `<ol start="${Number(item[1])}">` : '<ul>';
                    list = kind;
                }
                html += `<li>${inline(item[2])}</li>`;
            } else if (line !== '') {
                close();
                html += `<p>${inline(line)}</p>`;
            }
        }
        close();

        return html + (code === null ? '' : `<pre><code>${escape(code.join('\n'))}</code></pre>`);
    },
}));

Alpine.start();

// Everything below is a convenience. Every page works without it.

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

// "KI befragen" is rendered from the last known state. Ask once whether the model answers right now.
const aiButtons = [...document.querySelectorAll('[data-ai-button]')];

if (aiButtons.length > 0) {
    const refresh = async () => {
        let available = false;

        try {
            available = (await (await fetch(aiButtons[0].dataset.status, { headers: { Accept: 'application/json' } })).json()).available === true;
        } catch {
            // No answer counts as not available.
        }

        for (const button of aiButtons) {
            button.disabled = !available;
            available ? button.removeAttribute('title') : button.setAttribute('title', button.dataset.unavailable);
        }
    };

    refresh();
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && refresh());
}
