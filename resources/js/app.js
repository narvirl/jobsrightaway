/**
 * Small, dependency-free behaviour for the public site.
 */

// Toggle elements: <button data-toggle="#id">
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-toggle]');
    if (trigger) {
        const target = document.querySelector(trigger.dataset.toggle);
        if (target) {
            const open = target.classList.toggle('hidden') === false;
            document.querySelectorAll(`[data-toggle="${trigger.dataset.toggle}"]`).forEach((el) => el.setAttribute('aria-expanded', String(open)));
            document.body.classList.toggle('overflow-hidden', open && target.id === 'filters-panel' && window.innerWidth < 1024);
        }
        return;
    }

    // Clicking the dimmed backdrop closes the mobile filter drawer.
    const panel = document.getElementById('filters-panel');
    if (panel && event.target === panel) {
        panel.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
});

// Filters submit as soon as they change (desktop). On mobile the drawer has its own button.
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.addEventListener('change', (event) => {
        if (event.target.matches('input[type="search"], input[type="text"]')) {
            return;
        }
        const inDrawer = event.target.closest('#filters-panel') && window.innerWidth < 1024;
        if (!inDrawer) {
            form.requestSubmit();
        }
    });

    // Drop empty params so URLs stay clean and shareable.
    form.addEventListener('submit', () => {
        form.querySelectorAll('input, select').forEach((field) => {
            if ((field.type === 'search' || field.type === 'text' || field.tagName === 'SELECT') && !field.value) {
                field.disabled = true;
            }
            if (field.name === 'sort' && field.value === 'newest') {
                field.disabled = true;
            }
        });
    });
});

// Reading progress bar on job pages.
const progress = document.getElementById('read-progress');
if (progress) {
    const update = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        progress.style.width = `${max > 0 ? Math.min(100, (window.scrollY / max) * 100) : 0}%`;
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
}

// Skills checklist score on the "before you apply" page.
document.querySelectorAll('[data-skill-check]').forEach((box) => {
    const inputs = [...box.querySelectorAll('[data-skill]')];
    const score = box.querySelector('[data-skill-score]');
    const bar = box.querySelector('[data-skill-bar]');
    const message = box.querySelector('[data-skill-message]');

    box.addEventListener('change', () => {
        const ticked = inputs.filter((input) => input.checked).length;
        const pct = Math.round((ticked / inputs.length) * 100);
        score.textContent = pct;
        bar.style.width = `${pct}%`;
        message.classList.remove('hidden');
        message.textContent = pct >= 70
            ? '🔥 Strong match. Lead with these skills in your application.'
            : pct >= 40
                ? '👍 Solid base. Mention how you are closing the gaps.'
                : '🌱 A stretch role. Highlight transferable projects and eagerness to learn.';
    });
});

// Initialise any AdSense units on the page.
document.querySelectorAll('ins.adsbygoogle').forEach(() => {
    try {
        (window.adsbygoogle = window.adsbygoogle || []).push({});
    } catch (error) {
        // Ad blockers throw here; nothing to do.
    }
});

// Interim ad frames: after the page has loaded, load only the frames that are visible at this screen width.
const loadAdFrames = () => {
    document.querySelectorAll('iframe[data-ad-frame]').forEach((frame) => {
        if (frame.offsetParent !== null) {
            frame.src = frame.dataset.adFrame;
            frame.removeAttribute('data-ad-frame');
        }
    });
};
if (document.readyState === 'complete') {
    loadAdFrames();
} else {
    window.addEventListener('load', loadAdFrames);
}

document.addEventListener('click', (event) => {
    const close = event.target.closest('[data-ad-close]');
    if (close) {
        document.querySelector(close.dataset.adClose)?.remove();
    }
});

// Apply-click ad: the employer's site opens in a new tab as usual; the tab left behind loads the ad,
// at most once per visitor per 24 hours. Never on page load or any other click.
const applyAdUrl = document.querySelector('meta[name="apply-ad"]')?.content;
if (applyAdUrl) {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-apply-ad]');
        if (!link || event.defaultPrevented || event.button !== 0) {
            return;
        }
        try {
            const lastShown = Number(localStorage.getItem('jra_apply_ad') || 0);
            if (Date.now() - lastShown < 24 * 60 * 60 * 1000) {
                return;
            }
            localStorage.setItem('jra_apply_ad', String(Date.now()));
        } catch {
            return;
        }
        setTimeout(() => window.location.assign(applyAdUrl), 400);
    });
}

// Header dropdowns (<details data-dropdown>): one open at a time; close on outside click or Escape.
const dropdowns = [...document.querySelectorAll('details[data-dropdown]')];
dropdowns.forEach((dropdown) => {
    dropdown.addEventListener('toggle', () => {
        if (dropdown.open) {
            dropdowns.filter((other) => other !== dropdown).forEach((other) => other.removeAttribute('open'));
        }
    });
});
document.addEventListener('click', (event) => {
    dropdowns.filter((dropdown) => dropdown.open && !dropdown.contains(event.target)).forEach((dropdown) => dropdown.removeAttribute('open'));
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        dropdowns.forEach((dropdown) => dropdown.removeAttribute('open'));
    }
});

// Save-job hearts: toggle in place without leaving the page.
document.addEventListener('submit', async (event) => {
    const form = event.target.closest('form[data-save-form]');
    if (!form) {
        return;
    }
    event.preventDefault();
    const button = form.querySelector('button');
    button.disabled = true;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        if (!response.ok) {
            throw new Error(response.status);
        }
        const { saved, count } = await response.json();
        document.querySelectorAll(`form[data-save-form][action="${form.action}"] button`).forEach((other) => {
            other.setAttribute('aria-pressed', String(saved));
            other.setAttribute('aria-label', saved ? 'Remove from saved jobs' : 'Save job');
        });
        document.querySelectorAll('[data-saved-count]').forEach((badge) => {
            badge.textContent = count;
            badge.classList.toggle('hidden', count === 0);
        });
    } catch {
        form.submit();
    } finally {
        button.disabled = false;
    }
});

// Checkboxes that reveal a related field: <input data-reveal="#id">
document.querySelectorAll('[data-reveal]').forEach((toggle) => {
    const target = document.querySelector(toggle.dataset.reveal);
    const sync = () => target?.classList.toggle('hidden', !toggle.checked);
    toggle.addEventListener('change', sync);
    sync();
});

// Flash toasts fade out on their own.
document.querySelectorAll('[data-toast]').forEach((toast) => {
    setTimeout(() => {
        toast.style.transition = 'opacity .4s, transform .4s';
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(8px)';
        setTimeout(() => toast.remove(), 450);
    }, 4500);
});

// Job post form: show the link or the email field for the chosen apply method.
document.querySelectorAll('[data-apply-method]').forEach((radio) => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('[data-apply-field]').forEach((field) => {
            field.classList.toggle('hidden', field.dataset.applyField !== radio.value);
        });
    });
});

// Search autocomplete for job title/skill/company and location fields.
function initSearchAutocomplete(inputId, listId, endpoint, renderItem) {
    const input = document.getElementById(inputId);
    const list = document.getElementById(listId);
    if (!input || !list) return;

    let timer, active = -1, items = [];

    const hide = () => { list.classList.add('hidden'); active = -1; };
    const show = () => list.classList.remove('hidden');

    const render = () => {
        list.innerHTML = items.map((item, i) => renderItem(item, i)).join('');
        [...list.children].forEach((li, i) => {
            li.addEventListener('mousedown', (e) => { e.preventDefault(); pick(i); });
            li.addEventListener('mouseenter', () => highlight(i));
        });
        items.length ? show() : hide();
    };

    const highlight = (i) => {
        active = i;
        [...list.children].forEach((li, j) => li.classList.toggle('bg-brand-50', j === i));
    };

    const pick = (i) => {
        input.value = typeof items[i] === 'object' ? items[i].label : items[i];
        hide();
        input.closest('form').requestSubmit();
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        if (input.value.length < 2) { hide(); return; }
        timer = setTimeout(async () => {
            try {
                const res = await fetch(endpoint + encodeURIComponent(input.value));
                items = await res.json();
                active = -1;
                render();
            } catch { hide(); }
        }, 220);
    });

    input.addEventListener('focus', () => { if (input.value.length >= 2) render(); });

    input.addEventListener('keydown', (e) => {
        if (list.classList.contains('hidden')) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); highlight(Math.min(active + 1, items.length - 1)); }
        if (e.key === 'ArrowUp')   { e.preventDefault(); highlight(Math.max(active - 1, 0)); }
        if (e.key === 'Enter' && active >= 0) { e.preventDefault(); pick(active); }
        if (e.key === 'Escape') hide();
    });

    document.addEventListener('click', (e) => { if (!input.contains(e.target) && !list.contains(e.target)) hide(); });
}

const liBase = 'flex cursor-pointer items-center gap-3 px-4 py-2.5 text-sm text-ink-800 hover:bg-ink-50';
const icons = { title: '💼', company: '🏢', skill: '⚡' };

initSearchAutocomplete('search-q', 'search-q-suggestions', '/search/suggestions?q=', (s) =>
    `<li class="${liBase}"><span>${icons[s.type] ?? '🔍'}</span><span>${s.label}</span><span class="ml-auto text-xs text-ink-400 capitalize">${s.type}</span></li>`
);

initSearchAutocomplete('search-location', 'search-location-suggestions', '/search/locations?q=', (s) =>
    `<li class="${liBase}"><span>📍</span><span>${s}</span></li>`
);

// WebMCP: lets an AI agent in the visitor's browser search jobs through a tool instead of clicking
// through the page. Results come back as Markdown from the same /jobs search the site uses.
const modelContext = navigator.modelContext;
if (modelContext && typeof modelContext.registerTool === 'function') {
    try {
        modelContext.registerTool({
            name: 'search_jobs',
            description: 'Search live job listings on JobsRightAway by keyword and location. Returns up to 20 jobs as Markdown, each with its title, company, location and a link to the full job page.',
            inputSchema: {
                type: 'object',
                properties: {
                    query: { type: 'string', description: 'Job title, skill or company, for example "flutter developer"' },
                    location: { type: 'string', description: 'City or country, or "remote" for remote jobs' },
                    posted_within_days: { type: 'integer', enum: [1, 3, 7, 14, 30], description: 'Only jobs posted in the last N days' },
                },
            },
            annotations: { readOnlyHint: true },
            async execute({ query, location, posted_within_days: postedWithinDays } = {}) {
                const url = new URL('/jobs', window.location.origin);
                if (query) url.searchParams.set('q', query);
                if (location) url.searchParams.set('location', location);
                if (postedWithinDays) url.searchParams.set('posted', String(postedWithinDays));

                const response = await fetch(url, { headers: { Accept: 'text/markdown' } });
                const text = response.ok ? await response.text() : `Search failed with HTTP ${response.status}.`;

                return { content: [{ type: 'text', text }] };
            },
        });
    } catch (error) {
        // An older or newer draft of the API may reject this shape; the page works the same without it.
    }
}
