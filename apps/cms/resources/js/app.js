/*
| The admin shell's scripts, ported from reference/cms.
*/

import { siteSettings } from './settings/site-settings.ts';

const THEME_KEY = 'gigastack-technology-theme';
const root = document.documentElement;
const systemDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

function stored(key) {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
}

function store(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Private browsing: the choice still saves to the account.
    }
}

function meta(name) {
    return document.querySelector(`meta[name="${name}"]`)?.getAttribute('content');
}

/** The reference's apply(): set the theme and keep every toggle's state and label in step. */
function applyTheme(theme) {
    root.setAttribute('data-theme', theme);
    const dark = theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    });
}

/**
 * The CMS change to the reference toggle: the choice is saved to the user's account (so it follows them
 * to any device), and to this browser so the sign-in page matches next time.
 */
function saveTheme(theme) {
    store(THEME_KEY, theme);
    const endpoint = meta('theme-endpoint');
    if (!endpoint) {
        return;
    }
    fetch(endpoint, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': meta('csrf-token') ?? '',
        },
        body: JSON.stringify({ theme }),
    }).catch(() => {
        // Offline: the page has already switched; the next toggle saves again.
    });
}

applyTheme(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) {
        return;
    }
    const theme = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    applyTheme(theme);
    saveTheme(theme);
});

systemDark?.addEventListener?.('change', (event) => {
    if (!stored(THEME_KEY) && !meta('theme-saved')) {
        applyTheme(event.matches ? 'dark' : 'light');
    }
});

/* The reference's collapsible sidebar groups (Services, Site Settings), remembered in this browser. */
document.querySelectorAll('.side-group').forEach((group) => {
    const button = group.querySelector('.side-toggle');
    const key = `gigastack-technology-side-${group.dataset.group}`;
    if (!button) {
        return;
    }
    if (!group.classList.contains('is-open') && stored(key) === '1') {
        group.classList.add('is-open');
    }
    const sync = () => {
        const open = group.classList.contains('is-open');
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.setAttribute('aria-label', `${open ? 'Hide ' : 'Show '}${button.dataset.name} sections`);
    };
    sync();
    button.addEventListener('click', (event) => {
        event.preventDefault();
        group.classList.toggle('is-open');
        store(key, group.classList.contains('is-open') ? '1' : '0');
        sync();
    });
});

/* The reference new-item slug: lowercase ASCII words joined by hyphens, "&" read as "and", at most 80 characters. */
function slugify(text) {
    return text.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80).replace(/-+$/, '');
}

/*
| Alpine pieces of the component library (resources/views/components/ui). Livewire bundles Alpine and starts
| it on DOMContentLoaded, after this module has run, so registering on alpine:init is in time.
*/
function registerComponents(Alpine) {
    /* <x-ui.toast>: 4 s, or 6 s when it offers Undo, as the reference does. */
    Alpine.data('cmsToast', (initial) => ({
        visible: false,
        message: '',
        error: false,
        undo: null,
        timer: null,
        init() {
            if (initial) {
                this.$nextTick(() => this.show(initial));
            }
        },
        show(detail) {
            const options = Array.isArray(detail) ? detail[0] ?? {} : detail ?? {};
            clearTimeout(this.timer);
            this.message = options.message ?? '';
            this.error = Boolean(options.error);
            this.undo = options.undo ?? null;
            this.visible = true;
            this.timer = setTimeout(() => this.hide(), this.undo ? 6000 : 4000);
        },
        hide() {
            clearTimeout(this.timer);
            this.visible = false;
            this.undo = null;
        },
        runUndo() {
            const undo = this.undo;
            this.hide();
            if (!undo) {
                return;
            }
            const [event, params] = typeof undo === 'string' ? [undo, {}] : [undo.event, undo.params ?? {}];
            if (window.Livewire) {
                window.Livewire.dispatch(event, params);
            } else {
                window.dispatchEvent(new CustomEvent(event, { detail: params }));
            }
        },
    }));

    /*
    | <x-editor.shell> for a new item (reference/cms *-new): the name or title fills the slug until the slug
    | is edited, the slug fills the canonical URL until that is edited, and Publish stays disabled until
    | every required field is filled, with the hint naming what is still needed. The server checks again.
    */
    Alpine.data('cmsNewItem', (options) => ({
        dirty: false,
        slugTouched: false,
        canonicalTouched: false,
        init() {
            const field = (id) => document.getElementById(id);
            this.$el.addEventListener('input', (event) => {
                const target = event.target;
                if (event.cmsSynced) {
                    return;
                }
                if (target.id === options.nameId && !this.slugTouched) {
                    this.set(field(options.slugId), slugify(target.value));
                }
                if (target.id === options.slugId) {
                    this.slugTouched = target.value !== '';
                    const cleaned = target.value.toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/-{2,}/g, '-').slice(0, 80);
                    if (cleaned !== target.value) {
                        this.set(target, cleaned);
                    }
                }
                if (target.id === options.canonicalId) {
                    this.canonicalTouched = target.value !== '';
                }
                if ([options.nameId, options.slugId].includes(target.id) && !this.canonicalTouched) {
                    const slug = field(options.slugId)?.value ?? '';
                    this.set(field(options.canonicalId), slug ? options.canonicalBase + slug : '');
                }
                this.gate();
            });
            this.$el.addEventListener('change', () => this.gate());
            this.$el.addEventListener('focusout', (event) => {
                if (event.target.id === options.slugId && event.target.value !== slugify(event.target.value)) {
                    this.set(event.target, slugify(event.target.value));
                }
            });
            // Livewire morphs add and remove fields; one check per frame is enough. gate() writes only real changes,
            // so its own edits do not wake the observer again.
            let queued = false;
            new MutationObserver(() => {
                if (!queued) {
                    queued = true;
                    requestAnimationFrame(() => {
                        queued = false;
                        this.gate();
                    });
                }
            }).observe(this.$el, { childList: true, subtree: true });
            this.$nextTick(() => this.gate());
        },
        set(input, value) {
            if (!input || input.value === value) {
                return;
            }
            input.value = value;
            const event = new Event('input', { bubbles: true });
            event.cmsSynced = true;
            input.dispatchEvent(event);
        },
        gate() {
            const form = this.$el.querySelector('#editor');
            if (!form) {
                return;
            }
            const filled = (input) => input.value.trim() !== '';
            const missing = [...form.querySelectorAll('[required]')].filter((input) => !filled(input)).map((input) => {
                const label = form.querySelector(`label[for="${input.id}"]`);
                return (label ? label.textContent : input.getAttribute('aria-label') ?? '').replace('*', '').trim();
            });
            form.querySelectorAll('[data-gate]').forEach((group) => {
                const items = [...group.querySelectorAll('.repeat-item')];
                const complete = items.some((item) => {
                    const inputs = [...item.querySelectorAll('input[type="text"], textarea')];
                    return inputs.length > 0 && inputs.every(filled);
                });
                if (!complete) {
                    missing.push(group.dataset.gate);
                }
            });
            form.querySelectorAll('[data-gate-missing]').forEach((marker) => missing.push(marker.dataset.gateMissing));
            const publish = document.getElementById('publish');
            if (publish) {
                publish.disabled = missing.length > 0;
                publish.setAttribute('aria-disabled', missing.length > 0 ? 'true' : 'false');
            }
            const hint = document.getElementById('publish-hint');
            if (hint) {
                const text = missing.length > 0 ? `Publish unlocks once the required fields are filled. Still needed: ${missing.join(', ')}.` : options.ready;
                if (hint.textContent !== text) {
                    hint.textContent = text;
                }
            }
        },
    }));

    /* <x-ui.tabs>: arrow keys select the next tab (automatic activation), Home and End the ends. */
    Alpine.data('cmsTabs', (id, names, selected) => ({
        id,
        names,
        active: selected,
        select(name) {
            this.active = name;
            this.$nextTick(() => document.getElementById(`${this.id}-tab-${name}`)?.focus());
        },
        move(step) {
            const index = this.names.indexOf(this.active);
            this.select(this.names[(index + step + this.names.length) % this.names.length]);
        },
    }));

    /* Site Settings (resources/views/livewire/settings): the reference screen's script. */
    Alpine.data('siteSettings', siteSettings);
}

if (window.Alpine) {
    registerComponents(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => registerComponents(window.Alpine));
}
