{{-- Crop and background removal for the card's logo and signature. The result is a PNG that replaces the
    chosen file in the same input, so saving works as for any upload. The student photo editor
    (partials/photo-crop) cuts out a person with a model; a logo or signature is cleared by its paper colour. --}}
<dialog class="ds-crop-dialog csm-editor" id="cardImageEditor" aria-labelledby="cardImageEditorTitle">
    <div class="ds-crop-dialog__head">
        <h2 class="ds-crop-dialog__title" id="cardImageEditorTitle">{{ __('Edit image') }}</h2>
        <button type="button" class="ds-crop-dialog__close" data-editor-cancel aria-label="{{ __('Close') }}">&times;</button>
    </div>
    <div class="ds-crop-dialog__body">
        <canvas class="csm-editor__canvas" tabindex="0" aria-label="{{ __('Crop area. Drag a corner to resize, or drag inside to move. Arrow keys move, Shift and arrow keys resize.') }}"></canvas>
        <div class="csm-editor__tools">
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-editor-trim>{{ __('Trim empty edges') }}</button>
            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-editor-full>{{ __('Whole image') }}</button>
        </div>
        <label class="csm-editor__check"><input type="checkbox" data-editor-remove> {{ __('Make the background transparent') }}</label>
        <div class="csm-editor__options" data-editor-options hidden>
            <label class="ds-crop-zoom">
                <span>{{ __('Strength') }}</span>
                <input type="range" min="10" max="160" step="2" value="60" data-editor-strength>
            </label>
            <label class="csm-editor__check"><input type="checkbox" data-editor-inside> {{ __('Also clear gaps inside shapes and letters') }}</label>
        </div>
        <p class="ds-crop-dialog__hint" data-editor-status aria-live="polite">{{ __('Drag the corners to crop.') }}</p>
    </div>
    <div class="ds-crop-dialog__foot">
        <button type="button" class="ds-btn ds-btn--secondary" data-editor-cancel>{{ __('Cancel') }}</button>
        <button type="button" class="ds-btn ds-btn--primary" data-editor-use><i class="fas fa-check" aria-hidden="true"></i>{{ __('Use this image') }}</button>
    </div>
</dialog>

<style>
    .csm-editor.ds-crop-dialog { width: min(420px, calc(100vw - 32px)); max-height: calc(100vh - 32px); }
    .csm-editor__canvas { max-width: 100%; border: 1px solid var(--c-border); background: repeating-conic-gradient(#d8dde6 0 25%, #fff 0 50%) 0 0 / 16px 16px; touch-action: none; cursor: crosshair; }
    .csm-editor__tools { display: flex; gap: var(--sp-2); }
    .csm-editor__check { display: flex; align-items: center; gap: 8px; align-self: flex-start; margin: 0; font-size: var(--fs-sm); cursor: pointer; }
    .csm-editor__options { display: flex; flex-direction: column; gap: var(--sp-2); width: 100%; }
    .csm-editor__options[hidden] { display: none; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dialog = document.getElementById('cardImageEditor');
        if (!dialog || typeof dialog.showModal !== 'function' || typeof DataTransfer !== 'function') {
            document.querySelectorAll('[data-edit-image]').forEach((button) => { button.hidden = true; });
            return;
        }

        const inputs = {
            cardLogoInput: { preview: 'cardLogoPreview', inside: false },
            cardPrincipalSignatureInput: { preview: 'cardPrincipalSignaturePreview', inside: true },
        };
        const MAX_BYTES = 100 * 1024, MAX_SIDE = 800, VIEW_W = 360, VIEW_H = 260, HANDLE = 14;
        const canvas = dialog.querySelector('.csm-editor__canvas');
        const context = canvas.getContext('2d');
        const remove = dialog.querySelector('[data-editor-remove]');
        const options = dialog.querySelector('[data-editor-options]');
        const strength = dialog.querySelector('[data-editor-strength]');
        const inside = dialog.querySelector('[data-editor-inside]');
        const status = dialog.querySelector('[data-editor-status]');
        const hint = status.textContent;

        const originals = {};   // input id -> the unedited image, so Edit can start again from it
        const accepted = {};    // input id -> the edited File now in the input
        let target = null;      // id of the input being edited
        let source = null;      // canvas of the original, scaled to MAX_SIDE at most
        let result = null;      // source with the background applied
        let box = null;         // crop rectangle in source pixels
        let view = 1;           // screen pixels per source pixel
        let drag = null;
        let passThrough = false;

        function setFile(input, file) {
            const transfer = new DataTransfer();
            if (file) transfer.items.add(file);
            input.files = transfer.files;
        }

        // Clears pixels close to the colour around the border. By default only what connects to the edge,
        // so white inside a logo stays white.
        function clearBackground() {
            const { width, height } = source;
            const image = source.getContext('2d').getImageData(0, 0, width, height);
            const data = image.data;
            const border = [];
            for (let x = 0; x < width; x++) border.push(x, (height - 1) * width + x);
            for (let y = 0; y < height; y++) border.push(y * width, y * width + width - 1);
            // The median per channel ignores the few border pixels that belong to the drawing.
            const paper = [0, 1, 2].map((channel) => {
                const values = border.filter((p) => data[p * 4 + 3] > 0).map((p) => data[p * 4 + channel]).sort((a, b) => a - b);
                return values.length ? values[values.length >> 1] : 255;
            });
            const limit = Number(strength.value), soft = 30;
            const distance = (p) => Math.hypot(data[p * 4] - paper[0], data[p * 4 + 1] - paper[1], data[p * 4 + 2] - paper[2]);
            const fade = (p) => {
                const d = distance(p);
                if (d < limit + soft) data[p * 4 + 3] = Math.min(data[p * 4 + 3], Math.round(Math.max(0, d - limit) / soft * 255));
            };

            if (inside.checked) {
                for (let p = 0; p < width * height; p++) fade(p);
            } else {
                const seen = new Uint8Array(width * height);
                const stack = border.slice();
                while (stack.length) {
                    const p = stack.pop();
                    if (seen[p]) continue;
                    seen[p] = 1;
                    const clear = data[p * 4 + 3] === 0 || distance(p) < limit;
                    fade(p);
                    if (!clear) continue;
                    const x = p % width;
                    if (x > 0) stack.push(p - 1);
                    if (x < width - 1) stack.push(p + 1);
                    if (p >= width) stack.push(p - width);
                    if (p < width * (height - 1)) stack.push(p + width);
                }
            }

            const out = document.createElement('canvas');
            out.width = width;
            out.height = height;
            out.getContext('2d').putImageData(image, 0, 0);
            return out;
        }

        function draw() {
            context.clearRect(0, 0, canvas.width, canvas.height);
            context.drawImage(result, 0, 0, canvas.width, canvas.height);
            const x = box.x * view, y = box.y * view, w = box.w * view, h = box.h * view;
            context.fillStyle = 'rgba(15, 23, 42, .45)';
            context.beginPath();
            context.rect(0, 0, canvas.width, canvas.height);
            context.rect(x, y, w, h);
            context.fill('evenodd');
            context.strokeStyle = '#2563eb';
            context.lineWidth = 2;
            context.strokeRect(x, y, w, h);
            context.fillStyle = '#2563eb';
            [[x, y], [x + w, y], [x, y + h], [x + w, y + h]].forEach(([cx, cy]) => context.fillRect(cx - 5, cy - 5, 10, 10));
        }

        function refresh() {
            options.hidden = !remove.checked;
            result = remove.checked ? clearBackground() : source;
            draw();
        }

        function fullBox() {
            box = { x: 0, y: 0, w: source.width, h: source.height };
        }

        function open(id, image) {
            target = id;
            const scale = Math.min(1, MAX_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
            source = document.createElement('canvas');
            source.width = Math.max(1, Math.round(image.naturalWidth * scale));
            source.height = Math.max(1, Math.round(image.naturalHeight * scale));
            source.getContext('2d').drawImage(image, 0, 0, source.width, source.height);
            view = Math.min(VIEW_W / source.width, VIEW_H / source.height);
            canvas.width = Math.round(source.width * view);
            canvas.height = Math.round(source.height * view);
            remove.checked = false;
            strength.value = 60;
            inside.checked = inputs[id].inside;
            status.textContent = hint;
            fullBox();
            refresh();
            dialog.showModal();
        }

        function load(id, url) {
            const image = new Image();
            image.onload = () => { originals[id] = image; open(id, image); };
            image.onerror = () => window.alert(@json(__('This file is not an image we can read.')));
            image.src = url;
        }

        // Catch a newly chosen file before the page previews it: it goes through the editor first.
        document.addEventListener('change', (event) => {
            const input = event.target;
            if (!inputs[input.id] || passThrough) return;
            const file = input.files[0];
            event.stopPropagation();
            setFile(input, accepted[input.id]);
            if (file) load(input.id, URL.createObjectURL(file));
        }, true);

        document.querySelectorAll('[data-edit-image]').forEach((button) => button.addEventListener('click', () => {
            const id = button.dataset.editImage;
            if (originals[id]) { open(id, originals[id]); return; }
            const url = document.getElementById(inputs[id].preview)?.getAttribute('src');
            if (!url) { document.getElementById(id).click(); return; }
            // The saved image's URL is built from APP_URL, which can be another host than this page;
            // a cross-origin image would block saving, so load it from this site's own path.
            load(id, url.startsWith('data:') ? url : new URL(url, location.href).pathname);
        }));

        // A different card type has different images.
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.js-card-type-switch')) return;
            Object.keys(inputs).forEach((id) => { delete originals[id]; delete accepted[id]; });
        });

        // ---- Crop: drag a corner to resize, inside to move, outside to draw a new rectangle.
        const point = (event) => {
            const rect = canvas.getBoundingClientRect();
            return { x: (event.clientX - rect.left) / rect.width * source.width, y: (event.clientY - rect.top) / rect.height * source.height };
        };
        const clamp = (value, max) => Math.min(max, Math.max(0, value));

        canvas.addEventListener('pointerdown', (event) => {
            const p = point(event), near = HANDLE / view;
            const xs = [box.x, box.x + box.w], ys = [box.y, box.y + box.h];
            const i = xs.findIndex((x) => Math.abs(p.x - x) < near), j = ys.findIndex((y) => Math.abs(p.y - y) < near);
            if (i > -1 && j > -1) drag = { anchor: { x: xs[1 - i], y: ys[1 - j] } };
            else if (p.x > xs[0] && p.x < xs[1] && p.y > ys[0] && p.y < ys[1] && (box.w < source.width || box.h < source.height)) drag = { offset: { x: p.x - box.x, y: p.y - box.y } };
            else drag = { anchor: p };
            canvas.setPointerCapture(event.pointerId);
        });
        canvas.addEventListener('pointermove', (event) => {
            if (!drag) return;
            const p = point(event);
            if (drag.offset) {
                box.x = clamp(p.x - drag.offset.x, source.width - box.w);
                box.y = clamp(p.y - drag.offset.y, source.height - box.h);
            } else {
                const x = clamp(p.x, source.width), y = clamp(p.y, source.height);
                const w = Math.abs(x - drag.anchor.x), h = Math.abs(y - drag.anchor.y);
                if (w < 8 || h < 8) return;
                box = { x: Math.min(x, drag.anchor.x), y: Math.min(y, drag.anchor.y), w, h };
            }
            draw();
        });
        ['pointerup', 'pointercancel'].forEach((type) => canvas.addEventListener(type, () => { drag = null; }));
        canvas.addEventListener('keydown', (event) => {
            const step = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[event.key];
            if (!step) return;
            event.preventDefault();
            const by = Math.max(1, Math.round(source.width / 100));
            if (event.shiftKey) {
                box.w = Math.min(source.width - box.x, Math.max(8, box.w + step[0] * by));
                box.h = Math.min(source.height - box.y, Math.max(8, box.h + step[1] * by));
            } else {
                box.x = clamp(box.x + step[0] * by, source.width - box.w);
                box.y = clamp(box.y + step[1] * by, source.height - box.h);
            }
            draw();
        });

        dialog.querySelector('[data-editor-full]').addEventListener('click', () => { fullBox(); draw(); });
        dialog.querySelector('[data-editor-trim]').addEventListener('click', () => {
            // Shrink to what is not transparent (or, with the background kept, not near-white).
            const data = result.getContext('2d').getImageData(0, 0, result.width, result.height).data;
            let left = result.width, top = result.height, right = -1, bottom = -1;
            for (let y = 0; y < result.height; y++) {
                for (let x = 0; x < result.width; x++) {
                    const p = (y * result.width + x) * 4;
                    if (data[p + 3] < 20 || (data[p] > 240 && data[p + 1] > 240 && data[p + 2] > 240)) continue;
                    left = Math.min(left, x); right = Math.max(right, x);
                    top = Math.min(top, y); bottom = Math.max(bottom, y);
                }
            }
            if (right < 0) return;
            box = { x: left, y: top, w: right - left + 1, h: bottom - top + 1 };
            draw();
        });
        [remove, strength, inside].forEach((control) => control.addEventListener('input', (event) => {
            event.stopPropagation();   // not a card setting: do not mark the form unsaved
            refresh();
        }));
        [remove, strength, inside].forEach((control) => control.addEventListener('change', (event) => event.stopPropagation()));

        dialog.querySelectorAll('[data-editor-cancel]').forEach((button) => button.addEventListener('click', () => dialog.close()));
        dialog.querySelector('[data-editor-use]').addEventListener('click', () => {
            const id = target;
            // PNG keeps transparency; make it smaller until it fits the upload limit.
            (function encode(scale) {
                const out = document.createElement('canvas');
                out.width = Math.max(1, Math.round(box.w * scale));
                out.height = Math.max(1, Math.round(box.h * scale));
                out.getContext('2d').drawImage(result, box.x, box.y, box.w, box.h, 0, 0, out.width, out.height);
                out.toBlob((blob) => {
                    if (!blob) { status.textContent = @json(__('This image could not be prepared. Try another one.')); return; }
                    if (blob.size > MAX_BYTES && out.width > 60) { encode(scale * 0.85); return; }
                    const input = document.getElementById(id);
                    accepted[id] = new File([blob], 'image.png', { type: 'image/png', lastModified: Date.now() });
                    setFile(input, accepted[id]);
                    dialog.close();
                    passThrough = true;   // let the page preview it and mark the form unsaved
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    passThrough = false;
                }, 'image/png');
            })(1);
        });
    });
</script>
