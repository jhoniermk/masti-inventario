/* Visor accesible de las evidencias de las fichas de equipo. */
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.createElement('dialog');
    dialog.className = 'detalle-lightbox';
    dialog.innerHTML = '<form method="dialog"><button class="detalle-lightbox-close" aria-label="Cerrar imagen"><i class="bi bi-x-lg"></i></button></form><img alt=""><p></p>';
    document.body.append(dialog);
    let opener;
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-gallery-src]');
        if (!button || !button.dataset.gallerySrc) return;
        event.preventDefault();
        opener = button;
        const label = button.dataset.galleryLabel || 'Evidencia del equipo';
        dialog.querySelector('img').src = button.dataset.gallerySrc;
        dialog.querySelector('img').alt = label;
        dialog.querySelector('p').textContent = label;
        dialog.showModal();
    });
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => opener?.focus());
});
