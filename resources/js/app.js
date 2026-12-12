import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

const TOAST_TITLES = { success: 'Salvo', updated: 'Atualizado', deleted: 'Excluído', error: 'Erro' };

// O x-show só exibe o elemento depois do próximo ciclo; focar antes disso não funciona.
const whenVisible = (component, callback) => component.$nextTick(() => setTimeout(callback));

/* Avisos no canto superior direito. Erros ficam na tela até serem fechados. */
Alpine.data('toasts', (initial = []) => ({
    items: [],
    next: 0,
    timers: {},

    init() {
        this.$nextTick(() => initial.forEach((toast) => this.add(toast)));
    },

    add({ type = 'success', message = '' } = {}) {
        if (!message) return;
        const id = ++this.next;
        const kind = TOAST_TITLES[type] ? type : 'success';
        this.items.push({ id, type: kind, title: TOAST_TITLES[kind], message: String(message) });
        this.resume(id, kind);
    },

    resume(id, type) {
        if (type === 'error') return;
        this.pause(id);
        this.timers[id] = setTimeout(() => this.remove(id), 6000);
    },

    pause(id) {
        clearTimeout(this.timers[id]);
    },

    remove(id) {
        this.pause(id);
        this.items = this.items.filter((item) => item.id !== id);
    },
}));

/* Seleção no padrão listbox. */
Alpine.data('dropdown', (options = [], selected = null) => ({
    options,
    open: false,
    value: selected,
    active: 0,

    get label() {
        return this.options.find((option) => option.value === this.value)?.label ?? 'Selecione';
    },

    show() {
        this.active = Math.max(0, this.options.findIndex((option) => option.value === this.value));
        this.open = true;
        whenVisible(this, () => this.$refs.list.focus());
    },

    close(returnFocus = true) {
        this.open = false;
        if (returnFocus) this.$refs.trigger.focus();
    },

    move(step) {
        this.active = (this.active + step + this.options.length) % this.options.length;
    },

    pick(index = this.active) {
        this.value = this.options[index].value;
        this.$dispatch('dropdown-change', { value: this.value });
        this.close();
    },
}));

/* Menu de ações (três pontos). */
Alpine.data('kebab', (id) => ({
    open: false,

    items() {
        return [...this.$refs.menu.querySelectorAll('[role="menuitem"]')];
    },

    show(last = false) {
        this.open = true;
        whenVisible(this, () => this.items().at(last ? -1 : 0)?.focus());
    },

    close(returnFocus = true) {
        this.open = false;
        if (returnFocus) this.$refs.trigger.focus();
    },

    move(step) {
        const items = this.items();
        const current = items.indexOf(document.activeElement);
        items[(current + step + items.length) % items.length]?.focus();
    },

    run(action, question = null) {
        if (question && !window.confirm(question)) {
            this.close();
            return;
        }

        this.$dispatch('kebab-action', { action, id });
        this.close();
    },
}));

/* Prévia do endereço da loja enquanto a pessoa digita. O servidor valida de novo. */
Alpine.data('slugPreview', (initial = '') => ({
    slug: initial,
    edited: initial !== '',

    normalize(text) {
        return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60).replace(/-+$/, '');
    },

    follow(name) {
        if (!this.edited) this.slug = this.normalize(name);
    },
}));

Alpine.plugin(focus);
window.Alpine = Alpine;
window.notify = (type, message) => window.dispatchEvent(new CustomEvent('notify', { detail: { type, message } }));
Alpine.start();

/* ---------- Efeitos leves: nada aqui é necessário para ler ou usar a página ---------- */

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

function scrollReveal() {
    if (reducedMotion.matches || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            entry.target.classList.remove('reveal-pending');
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -10% 0px' });

    document.querySelectorAll('[data-reveal]').forEach((element) => {
        // O que já está na tela nunca é escondido.
        if (element.getBoundingClientRect().top < window.innerHeight) return;
        element.classList.add('reveal-pending');
        observer.observe(element);
    });

    // Quem navega por teclado nunca pode focar algo invisível.
    document.addEventListener('focusin', (event) => {
        event.target.closest('.reveal-pending')?.classList.remove('reveal-pending');
    });
}

function cursorSpotlight() {
    if (!finePointer.matches) return;

    document.addEventListener('pointermove', (event) => {
        const target = event.target.closest?.('[data-spotlight]');
        if (!target) return;
        const box = target.getBoundingClientRect();
        target.style.setProperty('--x', `${event.clientX - box.left}px`);
        target.style.setProperty('--y', `${event.clientY - box.top}px`);
    }, { passive: true });
}

function magneticButtons() {
    if (!finePointer.matches || reducedMotion.matches) return;

    document.querySelectorAll('[data-magnetic]').forEach((button) => {
        button.addEventListener('pointermove', (event) => {
            const box = button.getBoundingClientRect();
            button.style.setProperty('--mx', `${(event.clientX - box.left - box.width / 2) * 0.12}px`);
            button.style.setProperty('--my', `${(event.clientY - box.top - box.height / 2) * 0.2}px`);
        });
        button.addEventListener('pointerleave', () => {
            button.style.removeProperty('--mx');
            button.style.removeProperty('--my');
        });
    });
}

function parallax() {
    const layers = document.querySelectorAll('[data-parallax]');
    if (!layers.length || reducedMotion.matches) return;

    let waiting = false;
    window.addEventListener('scroll', () => {
        if (waiting) return;
        waiting = true;
        requestAnimationFrame(() => {
            layers.forEach((layer) => {
                layer.style.transform = `translateY(${window.scrollY * Number(layer.dataset.parallax)}px)`;
            });
            waiting = false;
        });
    }, { passive: true });
}

scrollReveal();
cursorSpotlight();
magneticButtons();
parallax();
