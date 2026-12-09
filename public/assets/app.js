const toast = document.querySelector('[data-toast]');
let toastTimer;

function showToast(message, type = '') {
    if (!toast) return;

    toast.textContent = message;
    toast.classList.remove('toast-success', 'toast-error');
    if (type === 'success' || type === 'error') {
        toast.classList.add(`toast-${type}`);
    }
    toast.classList.add('toast-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('toast-visible'), 5000);
}

const flashMessage = toast?.dataset.flashMessage;
if (flashMessage) {
    window.setTimeout(() => showToast(flashMessage, toast.dataset.flashType), 50);
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Die CSP blockiert style-Attribute im Markup, Zuweisungen über das CSSOM sind erlaubt.
document.querySelectorAll('img[data-ratio]').forEach((image) => {
    image.style.aspectRatio = image.dataset.ratio;
});

// Die Lade-Events fängt asset-loading.js ab. Hier nur das Sicherheitsnetz für Fälle,
// in denen ein Browser für Video/Audio gar kein passendes Event schickt.
document.querySelectorAll('.asset-frame:not(.asset-ready)').forEach((frame) => {
    const asset = frame.querySelector('img, video, audio, iframe');
    const ready = () => frame.classList.add('asset-ready');

    if (asset instanceof HTMLImageElement && asset.complete) {
        ready();
    } else if (asset instanceof HTMLMediaElement) {
        const idle = asset.networkState === HTMLMediaElement.NETWORK_IDLE
            || asset.networkState === HTMLMediaElement.NETWORK_NO_SOURCE;
        if (asset.readyState >= HTMLMediaElement.HAVE_METADATA || asset.error || idle) {
            ready();
        } else {
            window.setTimeout(ready, 8000);
        }
    }
});

// Tooltips zur Bildverwendung lassen sich mit Escape schließen, ohne Maus oder Fokus zu bewegen.
const usageNotes = document.querySelectorAll('.usage-note');
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        usageNotes.forEach((note) => note.classList.add('usage-note-dismissed'));
    }
});
usageNotes.forEach((note) => {
    ['mouseleave', 'blur'].forEach((type) => note.addEventListener(type, () => note.classList.remove('usage-note-dismissed')));
});

document.querySelectorAll('button[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            showToast(button.dataset.copyMessage || 'Bild-URL kopiert.');
        } catch {
            const input = button.parentElement.querySelector('input');
            input?.focus();
            input?.select();
            showToast('URL markiert. Zum Kopieren Ctrl+C oder Cmd+C drücken.');
        }
    });
});

document.querySelectorAll('button[data-share]').forEach((button) => {
    button.addEventListener('click', async () => {
        const shareData = { title: button.dataset.shareTitle, url: window.location.href };

        if (navigator.share) {
            try {
                await navigator.share(shareData);
                showToast('Rezept wurde geteilt.');
                return;
            } catch (error) {
                if (error.name === 'AbortError') return;
            }
        }

        try {
            await navigator.clipboard.writeText(shareData.url);
            showToast('Rezeptlink kopiert.');
        } catch {
            const fallback = document.querySelector('[data-share-fallback]');
            const input = fallback?.querySelector('[data-share-url]');
            if (fallback && input) {
                input.value = shareData.url;
                fallback.hidden = false;
                input.focus();
                input.select();
                showToast('Link markiert. Zum Kopieren Ctrl+C oder Cmd+C drücken.');
            }
        }
    });
});