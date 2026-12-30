import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.store('theme', {
    mode: document.documentElement.dataset.themePreference || 'system',
    dark: document.documentElement.classList.contains('dark'),

    apply() {
        const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;

        this.dark = this.mode === 'system' ? prefersDark : this.mode === 'dark';

        document.documentElement.classList.toggle('dark', this.dark);
        document.documentElement.style.colorScheme = this.dark ? 'dark' : 'light';
        document.documentElement.dataset.themePreference = this.mode;
    },

    setMode(mode) {
        this.mode = ['system', 'light', 'dark'].includes(mode) ? mode : 'system';
        this.apply();

        localStorage.setItem('themeMode', this.mode);
        localStorage.setItem('theme', this.dark ? 'dark' : 'light');

        if (document.documentElement.dataset.authenticated === '1') {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;

            fetch('/profile/theme', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ theme: this.mode }),
            }).catch(() => {});
        }
    },

    toggle() {
        this.setMode(this.dark ? 'light' : 'dark');
    },
});

Alpine.store('theme').apply();

if (window.matchMedia) {
    const themeMedia = window.matchMedia('(prefers-color-scheme: dark)');
    const syncSystemTheme = () => {
        if (Alpine.store('theme').mode === 'system') {
            Alpine.store('theme').apply();
        }
    };

    if (themeMedia.addEventListener) {
        themeMedia.addEventListener('change', syncSystemTheme);
    } else if (themeMedia.addListener) {
        themeMedia.addListener(syncSystemTheme);
    }
}

Alpine.data('quizForm', () => ({
    attempted: false,
    missing: [],

    check() {
        this.missing = Array.from(this.$el.querySelectorAll('[data-question]'))
            .filter((question) => !question.querySelector('input[type="radio"]:checked'))
            .map((question) => question.dataset.question);

        return this.missing.length === 0;
    },

    submit(event) {
        this.attempted = true;

        if (this.check()) {
            return;
        }

        event.preventDefault();

        this.$nextTick(() => {
            const first = this.$el.querySelector(`[data-question="${this.missing[0]}"]`);

            first?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    },

    recheck() {
        if (this.attempted) {
            this.check();
        }
    },
}));

Alpine.data('uiSelect', (config = {}) => ({
    open: false,
    value: String(config.value ?? ''),
    options: config.options || [],
    placeholder: config.placeholder || 'Select',
    submitOnSelect: Boolean(config.submitOnSelect),

    get label() {
        const match = this.options.find((option) => option.value === this.value);

        return match ? match.label : this.placeholder;
    },

    choose(value) {
        this.value = String(value);
        this.open = false;
        this.$el.dispatchEvent(new CustomEvent('select-change', { detail: this.value, bubbles: true }));

        if (this.submitOnSelect) {
            this.$nextTick(() => this.$el.closest('form')?.requestSubmit());
        }
    },
}));

Alpine.data('deckBuilder', (config = {}) => ({
    entries: [],
    sections: [
        { key: 'main', label: 'Main Deck', limit: ' / 40-60 cards' },
        { key: 'extra', label: 'Extra Deck', limit: ' / 15 cards' },
        { key: 'side', label: 'Side Deck', limit: ' / 15 cards' },
    ],
    search: '',
    results: [],
    loading: false,
    notice: '',
    shareCopied: false,
    ydkeCopied: false,
    importPayload: '',
    importing: false,
    importMessage: '',
    importError: false,

    init() {
        this.entries = (config.cards || []).map((card, index) => ({
            ...card,
            quantity: Number(card.quantity) || 1,
            key: `${card.card_id}-${card.card_role}-${index}`,
        }));

        this.searchCards();
    },

    autoGrow(el) {
        if (!el) {
            return;
        }

        el.style.height = 'auto';
        el.style.height = `${el.scrollHeight}px`;
    },

    countRole(role) {
        return this.entries
            .filter((entry) => entry.card_role === role)
            .reduce((sum, entry) => sum + Number(entry.quantity), 0);
    },

    get mainCount() {
        return this.countRole('main');
    },

    get extraCount() {
        return this.countRole('extra');
    },

    get sideCount() {
        return this.countRole('side');
    },

    get totalGp() {
        return this.entries.reduce(
            (sum, entry) => sum + Number(entry.genesys_points) * Number(entry.quantity),
            0
        );
    },

    entriesFor(role) {
        return this.entries.filter((entry) => entry.card_role === role);
    },

    copies(cardId) {
        return this.entries
            .filter((entry) => entry.card_id === cardId)
            .reduce((sum, entry) => sum + Number(entry.quantity), 0);
    },

    copyTotals() {
        return this.entries.reduce((totals, entry) => {
            totals[entry.card_id] = (totals[entry.card_id] || 0) + Number(entry.quantity);
            return totals;
        }, {});
    },

    isExtraType(type) {
        return /fusion|synchro|xyz|link/i.test(type || '');
    },

    addCard(card) {
        this.notice = '';

        if (this.copies(card.id) >= 3) {
            this.notice = `${card.name} already has the maximum of 3 copies.`;
            return;
        }

        const role = this.isExtraType(card.type) ? 'extra' : 'main';
        const existing = this.entries.find(
            (entry) => entry.card_id === card.id && entry.card_role === role
        );

        if (existing) {
            existing.quantity += 1;
            return;
        }

        this.entries.push({
            ...card,
            card_id: card.id,
            card_role: role,
            quantity: 1,
            key: `${card.id}-${role}-${Date.now()}`,
        });
    },

    increment(entry) {
        this.notice = '';

        if (this.copies(entry.card_id) >= 3) {
            this.notice = `${entry.name} already has the maximum of 3 copies.`;
            return;
        }

        entry.quantity += 1;
    },

    decrement(entry) {
        if (entry.quantity <= 1) {
            this.remove(entry);
            return;
        }

        entry.quantity -= 1;
    },

    remove(entry) {
        this.entries = this.entries.filter((item) => item.key !== entry.key);
    },

    changeRole(entry, role) {
        if (entry.card_role === role) {
            return;
        }

        const existing = this.entries.find(
            (item) => item !== entry && item.card_id === entry.card_id && item.card_role === role
        );

        if (existing) {
            existing.quantity += entry.quantity;
            this.remove(entry);
            return;
        }

        entry.card_role = role;
    },

    async searchCards() {
        this.loading = true;

        try {
            const response = await fetch(
                `${config.cardsUrl}?q=${encodeURIComponent(this.search || '')}`,
                { headers: { Accept: 'application/json' } }
            );

            if (!response.ok) {
                throw new Error('Search failed');
            }

            const payload = await response.json();
            this.results = Array.isArray(payload.data) ? payload.data : [];
        } catch (error) {
            this.results = [];
        } finally {
            this.loading = false;
        }
    },

    get issues() {
        const issues = [];

        if (this.mainCount < 40) {
            issues.push(`Main Deck needs at least 40 cards (currently ${this.mainCount}).`);
        } else if (this.mainCount > 60) {
            issues.push(`Main Deck can have at most 60 cards (currently ${this.mainCount}).`);
        }

        if (this.extraCount > 15) {
            issues.push(`Extra Deck can have at most 15 cards (currently ${this.extraCount}).`);
        }

        if (this.sideCount > 15) {
            issues.push(`Side Deck can have at most 15 cards (currently ${this.sideCount}).`);
        }

        if (this.totalGp > 100) {
            issues.push(`Total Genesys Points cannot exceed 100 (currently ${this.totalGp}).`);
        }

        Object.entries(this.copyTotals()).forEach(([cardId, count]) => {
            if (count > 3) {
                const entry = this.entries.find((item) => item.card_id === Number(cardId));
                issues.push(`${entry ? entry.name : 'Card'} has ${count} copies. A card can have at most 3 copies.`);
            }
        });

        return issues;
    },

    get isValid() {
        return this.issues.length === 0;
    },

    copyShare() {
        const input = document.getElementById('share-link');

        if (!input) {
            return;
        }

        const done = () => {
            this.shareCopied = true;
            setTimeout(() => {
                this.shareCopied = false;
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(done);
            return;
        }

        input.select();
        document.execCommand('copy');
        done();
    },

    async importDeck() {
        const payload = (this.importPayload || '').trim();

        this.importMessage = '';
        this.importError = false;

        if (!payload) {
            this.importMessage = 'Paste .YDK content or a ydke:// link first.';
            this.importError = true;
            return;
        }

        if (this.entries.length > 0 && !window.confirm('Importing will replace the cards currently in the builder. Continue ?')) {
            return;
        }

        this.importing = true;

        try {
            const response = await fetch(config.importUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: JSON.stringify({ payload }),
            });

            const data = await response.json().catch(() => null);

            if (!response.ok || !data) {
                throw new Error((data && data.message) || 'Could not import this deck. Reload the page and try again.');
            }

            this.entries = (data.entries || []).map((card, index) => ({
                ...card,
                quantity: Number(card.quantity) || 1,
                key: `${card.card_id}-${card.card_role}-${index}-${Date.now()}`,
            }));
            this.notice = '';
            this.importPayload = '';
            this.importMessage = data.message || 'Deck imported into the builder.';
            this.importError = false;
        } catch (error) {
            this.importMessage = error.message || 'Could not import this deck.';
            this.importError = true;
        } finally {
            this.importing = false;
        }
    },

    loadYdkFile(event) {
        const input = event.target;
        const file = input.files && input.files[0];

        if (!file) {
            return;
        }

        const reader = new FileReader();

        reader.onload = () => {
            this.importPayload = String(reader.result || '');
            this.importMessage = `Loaded ${file.name}. Click Import Into Builder to load its cards.`;
            this.importError = false;
            input.value = '';
        };

        reader.readAsText(file);
    },

    copyYdke() {
        const text = config.ydke || '';
        const done = () => {
            this.ydkeCopied = true;
            setTimeout(() => {
                this.ydkeCopied = false;
            }, 2000);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }

        const area = document.createElement('textarea');
        area.value = text;
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        document.execCommand('copy');
        document.body.removeChild(area);
        done();
    },
}));

Alpine.start();
