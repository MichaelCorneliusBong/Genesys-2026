import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),

    toggle() {
        this.dark = !this.dark;

        document.documentElement.classList.toggle('dark', this.dark);
        document.documentElement.style.colorScheme = this.dark ? 'dark' : 'light';

        localStorage.setItem('theme', this.dark ? 'dark' : 'light');
    },
});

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

Alpine.start();
