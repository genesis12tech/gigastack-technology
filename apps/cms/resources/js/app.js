/*
| The admin shell's scripts, ported from reference/cms.
*/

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
