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
