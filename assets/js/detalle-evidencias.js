/* Shared entry gallery; all DOM labels are assigned as text. */
(() => {
    'use strict';
    function init() {
        document.querySelectorAll('[data-entrada-gallery]').forEach(gallery => {
            if (gallery.dataset.initialized) return;
            gallery.dataset.initialized = 'true';
            const find = name => gallery.querySelector(`[data-gallery-${name}]`);
            let items = JSON.parse(find('items').textContent || '[]');
            let selected = 0;
            let busy = false;
            const message = text => { find('message').textContent = text; };
            const buttons = ['add', 'view', 'delete', 'expand', 'prev', 'next'];
            function update() {
                selected = Math.max(0, Math.min(selected, items.length - 1));
                const item = items[selected];
                find('content').hidden = !item;
                find('empty').hidden = !!item;
                find('count').textContent = `${items.length} ${items.length === 1 ? 'imagen' : 'imágenes'}`;
                buttons.forEach(name => { find(name).disabled = busy || (name !== 'add' && !item); });
                find('prev').hidden = find('next').hidden = items.length < 2;
                if (item) {
                    find('main').src = item.src;
                    find('main').alt = item.etiqueta;
                    find('main').hidden = false;
                    find('caption').textContent = item.etiqueta;
                    find('position').textContent = `${selected + 1} / ${items.length}`;
                    ['view', 'expand'].forEach(name => {
                        find(name).dataset.gallerySrc = item.src;
                        find(name).dataset.galleryLabel = item.etiqueta;
                    });
                } else {
                    find('main').removeAttribute('src');
                    ['view', 'expand'].forEach(name => {
                        delete find(name).dataset.gallerySrc;
                        delete find(name).dataset.galleryLabel;
                    });
                }
                const thumbs = find('thumbs');
                thumbs.replaceChildren();
                items.forEach((entry, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = `gallery-thumb${index === selected ? ' is-active' : ''}`;
                    button.setAttribute('aria-label', `Seleccionar imagen: ${entry.etiqueta}`);
                    button.setAttribute('aria-pressed', String(index === selected));
                    const image = document.createElement('img');
                    image.src = entry.src;
                    image.alt = entry.etiqueta;
                    image.loading = 'lazy';
                    const label = document.createElement('span');
                    label.textContent = entry.etiqueta;
                    const icon = document.createElement('i');
                    icon.className = 'bi bi-image';
                    icon.setAttribute('aria-hidden', 'true');
                    label.prepend(icon, document.createTextNode(' '));
                    button.append(image, label);
                    button.addEventListener('click', () => { selected = index; update(); thumbs.children[index]?.focus({ preventScroll: true }); });
                    thumbs.append(button);
                });
            }
            async function request(action, fields) {
                const data = new FormData();
                data.append('action', action);
                data.append('entrada_id', gallery.dataset.entradaId);
                data.append('csrf_token', gallery.dataset.csrf);
                Object.entries(fields).forEach(([key, value]) => data.append(key, value));
                const response = await fetch(gallery.dataset.endpoint, { method: 'POST', body: data, credentials: 'same-origin' });
                let result;
                try { result = await response.json(); }
                catch { throw new Error('No se recibió una respuesta válida. Recarga la página y verifica tu sesión.'); }
                if (!response.ok || !result.ok) throw new Error(result.error || 'No se pudo completar la operación.');
                items = result.imagenes;
                return result;
            }
            find('add').addEventListener('click', () => find('input').click());
            find('input').addEventListener('change', async event => {
                if (busy) return;
                const files = Array.from(event.target.files || []);
                event.target.value = '';
                if (!files.length) return;
                const errors = [];
                let uploaded = 0;
                busy = true;
                update();
                for (const file of files) {
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        errors.push(`${file.name}: solo se permiten JPG, PNG o WEBP.`);
                        continue;
                    }
                    if (file.size > 10 * 1024 * 1024 || file.size === 0) {
                        errors.push(`${file.name}: el tamaño debe ser mayor que cero y no superar 10 MB.`);
                        continue;
                    }
                    message(`Agregando imagen ${uploaded + 1} de ${files.length}…`);
                    try {
                        await request('agregar', { imagen: file, etiqueta: file.name.replace(/\.[^.]+$/, '') });
                        uploaded++;
                        selected = items.length - 1;
                    } catch (error) { errors.push(`${file.name}: ${error.message}`); }
                }
                busy = false;
                update();
                message([uploaded ? `${uploaded} ${uploaded === 1 ? 'imagen agregada' : 'imágenes agregadas'}.` : '', ...errors].filter(Boolean).join(' '));
            });
            find('delete').addEventListener('click', async () => {
                if (busy || !items[selected]) return;
                const item = items[selected];
                if (!window.confirm(`¿Eliminar la imagen “${item.etiqueta}” de esta entrada?`)) return;
                busy = true;
                update();
                message('Eliminando imagen…');
                try { await request('eliminar', { imagen_id: item.id }); message('Imagen eliminada.'); }
                catch (error) { message(error.message); }
                finally { busy = false; update(); }
            });
            find('prev').addEventListener('click', () => { selected = (selected - 1 + items.length) % items.length; update(); });
            find('next').addEventListener('click', () => { selected = (selected + 1) % items.length; update(); });
            update();
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
