// Wird bewusst blockierend im <head> geladen: Die Listener hängen so am Dokument, bevor das
// erste Bild, Video oder iframe geparst wird, und es geht kein Lade-Event verloren.
// load, error und die Medien-Events blubbern nicht, lassen sich aber in der Capture-Phase abfangen.
(() => {
    document.documentElement.classList.add('assets-js');

    const settle = (event) => {
        const frame = event.target instanceof Element ? event.target.closest('.asset-frame') : null;
        frame?.classList.add('asset-ready');
    };

    // suspend: Der Browser lädt (vorerst) nicht weiter, z. B. preload="metadata" auf iOS.
    ['load', 'error', 'loadeddata', 'suspend'].forEach((type) => {
        document.addEventListener(type, settle, true);
    });
})();
