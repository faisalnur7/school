{{-- Crop step for a portrait photo: the frame is the 300 × 450 photo that is saved.
    Include once, after the form that holds partials/photo-field, with the same $prefix. --}}
<dialog class="ds-crop-dialog" id="{{ $prefix }}PhotoCrop" aria-labelledby="{{ $prefix }}PhotoCropTitle">
    <div class="ds-crop-dialog__head">
        <h2 class="ds-crop-dialog__title" id="{{ $prefix }}PhotoCropTitle">{{ __('Crop the photo') }}</h2>
        <button type="button" class="ds-crop-dialog__close" data-crop-cancel aria-label="{{ __('Close') }}">&times;</button>
    </div>
    <div class="ds-crop-dialog__body">
        <div class="ds-crop-frame">
            <canvas width="600" height="900" tabindex="0" data-crop-canvas
                aria-label="{{ __('Photo crop area. Drag, or use the arrow keys, to move the photo.') }}"></canvas>
        </div>
        <label class="ds-crop-zoom">
            <span>{{ __('Zoom') }}</span>
            <input type="range" min="1" max="4" step="0.01" value="1" data-crop-zoom>
        </label>
        <div class="ds-crop-bg" role="group" aria-labelledby="{{ $prefix }}PhotoBgLabel">
            <span class="ds-crop-bg__label" id="{{ $prefix }}PhotoBgLabel">{{ __('Background') }}</span>
            <div class="ds-crop-bg__swatches">
                <button type="button" class="ds-crop-swatch ds-crop-swatch--original is-active" data-bg="" aria-pressed="true" title="{{ __('Original') }}" aria-label="{{ __('Original background') }}"></button>
                @foreach(['#ffffff' => __('White'), '#d6e6f5' => __('Light blue'), '#1f5fbf' => __('Blue'), '#d9dde3' => __('Grey')] as $bgColor => $bgName)
                    <button type="button" class="ds-crop-swatch" data-bg="{{ $bgColor }}" aria-pressed="false" title="{{ $bgName }}" aria-label="{{ __(':colour background', ['colour' => $bgName]) }}" style="--swatch: {{ $bgColor }}"></button>
                @endforeach
                <label class="ds-crop-swatch ds-crop-swatch--custom" title="{{ __('Other colour') }}">
                    <input type="color" value="#ffffff" data-bg-custom aria-label="{{ __('Other background colour') }}">
                </label>
            </div>
        </div>
        <p class="ds-crop-dialog__hint" data-bg-status aria-live="polite">{{ __('Drag to move. Saved as 300 × 450 px.') }}</p>
    </div>
    <div class="ds-crop-dialog__foot">
        <button type="button" class="ds-btn ds-btn--secondary" data-crop-cancel>{{ __('Cancel') }}</button>
        <button type="button" class="ds-btn ds-btn--primary" data-crop-use><i class="fas fa-check" aria-hidden="true"></i>{{ __('Use this photo') }}</button>
    </div>
</dialog>

<dialog class="ds-crop-dialog ds-view-dialog" id="{{ $prefix }}PhotoView" aria-labelledby="{{ $prefix }}PhotoViewTitle">
    <div class="ds-crop-dialog__head">
        <h2 class="ds-crop-dialog__title" id="{{ $prefix }}PhotoViewTitle">{{ __('Photo') }}</h2>
        <button type="button" class="ds-crop-dialog__close" data-view-close aria-label="{{ __('Close') }}">&times;</button>
    </div>
    <div class="ds-crop-dialog__body"><img src="" alt="" class="ds-view-dialog__img"></div>
</dialog>

<script>
    (function () {
        // ============= PHOTO =============

        const photo = document.getElementById(@json($prefix . 'ImageDropzone'));
        const photoInput = document.getElementById(@json($prefix . 'ImageInput'));
        const photoImage = photo.querySelector('img');
        const photoError = document.getElementById(@json($prefix . 'ImageError'));
        const photoActions = photo.parentElement.querySelector('.ds-photo__actions');
        const savedPhoto = photo.dataset.existingImageUrl || '';
        let photoUrl = null;

        const editButton = photo.querySelector('[data-photo-edit]');

        function showPhoto(url) {
            if (photoUrl && photoUrl !== url) URL.revokeObjectURL(photoUrl);
            photoUrl = url;
            const source = url || savedPhoto;
            photoImage.hidden = !source;
            if (source) photoImage.src = source; else photoImage.removeAttribute('src');
            photo.classList.toggle('has-image', !!source);
            photoActions.hidden = !url;
        }

        function resetPhoto(message) {
            photoInput.value = '';
            photoInput.dispatchEvent(new Event('input', { bubbles: true }));
            acceptedPhoto = null;
            cropSource = null;
            photoError.textContent = message || '';
            showPhoto(null);
        }

        // Every new photo goes through the crop step and is saved as a 300 × 450 JPEG under MaxImageSize::KB.
        // The cropped file is what the form sends; the original is kept only so "Adjust crop" can start again.
        const CROP_W = 300, CROP_H = 450, CROP_MAX_BYTES = {{ \App\Rules\MaxImageSize::KB - 5 }} * 1024;
        const cropDialog = document.getElementById(@json($prefix . 'PhotoCrop'));
        const cropCanvas = cropDialog.querySelector('[data-crop-canvas]');
        const cropZoom = cropDialog.querySelector('[data-crop-zoom]');
        const cropContext = cropCanvas.getContext('2d');
        const canSetFiles = typeof DataTransfer === 'function' && typeof cropDialog.showModal === 'function';
        let acceptedPhoto = null;  // the cropped File now in the input
        let cropSource = null;     // the original image, for "Adjust crop"
        let crop = null;
        let cropBackground = '';   // '' keeps the photo's own background; otherwise a colour such as #ffffff

        function setInputFile(file) {
            const transfer = new DataTransfer();
            if (file) transfer.items.add(file);
            photoInput.files = transfer.files;
            photoInput.dispatchEvent(new Event('input', { bubbles: true }));  // lets a form notice the photo changed (not 'change': that runs checkPhoto)
        }

        function clampCrop() {
            const scale = crop.base * crop.zoom;
            crop.x = Math.min(0, Math.max(CROP_W - crop.sw * scale, crop.x));
            crop.y = Math.min(0, Math.max(CROP_H - crop.sh * scale, crop.y));
        }

        function drawCrop(context, ratio) {
            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            context.fillStyle = cropBackground || '#ffffff';
            context.fillRect(0, 0, CROP_W, CROP_H);
            context.imageSmoothingQuality = 'high';
            const scale = crop.base * crop.zoom;
            context.drawImage(crop.src, crop.x, crop.y, crop.sw * scale, crop.sh * scale);
        }

        function redrawCrop() {
            clampCrop();
            drawCrop(cropContext, 2);
        }

        function startCrop(image) {
            const sw = image.naturalWidth, sh = image.naturalHeight;
            const base = Math.max(CROP_W / sw, CROP_H / sh);
            // Centred, nudged up a little so the face (usually in the upper half) stays in frame.
            crop = { original: image, src: image, sw, sh, base, zoom: 1, x: (CROP_W - sw * base) / 2, y: (CROP_H - sh * base) / 2.6 };
            cropZoom.value = 1;
            redrawCrop();
            cropDialog.showModal();
            cropCanvas.focus({ preventScroll: true });
            // Keep the background chosen last time: staff usually give every student the same one.
            if (cropBackground) applyBackground(cropBackground);
        }

        // ---- Background: find the student with MediaPipe's selfie model, in the browser, and put a colour behind them.
        // The library (about 15 MB with its runtime) loads only the first time a colour is picked; photos never leave the page.
        const MEDIAPIPE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.3.0';
        const SELFIE_MODEL = 'https://storage.googleapis.com/mediapipe-models/image_segmenter/selfie_segmenter/float16/latest/selfie_segmenter.tflite';
        const EDGE_FROM = 0.55, EDGE_TO = 0.9;
        const MASK_MAX_SIDE = 1024;  // the model works at a lower size; its mask is scaled back up, which also softens the edge
        const bgGroup = cropDialog.querySelector('.ds-crop-bg');
        const bgSwatches = [...bgGroup.querySelectorAll('[data-bg]')];
        const bgCustom = bgGroup.querySelector('[data-bg-custom]');
        const bgStatus = cropDialog.querySelector('[data-bg-status]');
        const bgHint = bgStatus.textContent;
        const masks = new WeakMap();  // original image -> mask canvas
        let segmenter = null;

        function loadSegmenter() {
            if (!segmenter) {
                segmenter = import(`${MEDIAPIPE}/vision_bundle.mjs`).then(async ({ FilesetResolver, ImageSegmenter }) => {
                    const files = await FilesetResolver.forVisionTasks(`${MEDIAPIPE}/wasm`);
                    return ImageSegmenter.createFromOptions(files, {
                        baseOptions: { modelAssetPath: SELFIE_MODEL },
                        runningMode: 'IMAGE',
                        outputConfidenceMasks: true,
                        outputCategoryMask: false,
                    });
                });
                segmenter.catch(() => { segmenter = null; });  // let the next try load it again
            }
            return segmenter;
        }

        // A canvas whose alpha is how sure the model is that each pixel is the student (1) rather than background (0).
        function personMask(model, image) {
            if (masks.has(image)) return masks.get(image);
            const width = image.naturalWidth || image.width, height = image.naturalHeight || image.height;
            const scale = Math.min(1, MASK_MAX_SIDE / Math.max(width, height));
            const input = document.createElement('canvas');
            input.width = Math.round(width * scale);
            input.height = Math.round(height * scale);
            input.getContext('2d').drawImage(image, 0, 0, input.width, input.height);

            const result = model.segment(input);
            const mask = result.confidenceMasks[0];
            const confidence = mask.getAsFloat32Array();
            const canvas = document.createElement('canvas');
            canvas.width = mask.width;
            canvas.height = mask.height;
            const context = canvas.getContext('2d');
            const pixels = context.createImageData(mask.width, mask.height);
            // The model's edge is soft and wide, which lets the old background show through as a coloured fringe.
            // Fade only between EDGE_FROM and EDGE_TO confidence, so the edge sits a little inside the student and stays smooth.
            for (let i = 0; i < confidence.length; i++) {
                const t = Math.min(1, Math.max(0, (confidence[i] - EDGE_FROM) / (EDGE_TO - EDGE_FROM)));
                pixels.data[i * 4 + 3] = Math.round(t * t * (3 - 2 * t) * 255);
            }
            context.putImageData(pixels, 0, 0);
            result.close();
            masks.set(image, canvas);
            return canvas;
        }

        function withBackground(image, mask, colour) {
            const width = image.naturalWidth || image.width, height = image.naturalHeight || image.height;
            const person = document.createElement('canvas');
            person.width = width;
            person.height = height;
            const personContext = person.getContext('2d');
            personContext.drawImage(image, 0, 0);
            personContext.globalCompositeOperation = 'destination-in';
            personContext.imageSmoothingQuality = 'high';
            personContext.drawImage(mask, 0, 0, width, height);

            const out = document.createElement('canvas');
            out.width = width;
            out.height = height;
            const outContext = out.getContext('2d');
            outContext.fillStyle = colour;
            outContext.fillRect(0, 0, width, height);
            outContext.drawImage(person, 0, 0);
            return out;
        }

        function showBackgroundChoice(colour) {
            const preset = bgSwatches.find(swatch => swatch.dataset.bg === colour);
            bgSwatches.forEach(swatch => {
                swatch.classList.toggle('is-active', swatch === preset);
                swatch.setAttribute('aria-pressed', swatch === preset ? 'true' : 'false');
            });
            bgCustom.parentElement.classList.toggle('is-active', !preset);
            if (!preset) bgCustom.parentElement.style.setProperty('--swatch', colour);
        }

        async function applyBackground(colour) {
            cropBackground = colour;
            showBackgroundChoice(colour);
            if (!crop) return;
            if (!colour) { crop.src = crop.original; redrawCrop(); return; }

            const target = crop;
            bgGroup.classList.add('is-busy');
            bgStatus.textContent = segmenter ? @json(__('Finding the person…')) : @json(__('Loading the background tool (first time only)…'));
            try {
                const model = await loadSegmenter();
                if (crop !== target || cropBackground !== colour) return;  // a newer photo or colour took over
                target.src = withBackground(target.original, personMask(model, target.original), colour);
                redrawCrop();
                bgStatus.textContent = bgHint;
            } catch (error) {
                console.error(error);
                if (crop !== target) return;
                bgStatus.textContent = @json(__('The background tool could not load. Check the internet connection and try again.'));
                cropBackground = '';
                showBackgroundChoice('');
                target.src = target.original;
                redrawCrop();
            } finally {
                bgGroup.classList.remove('is-busy');
            }
        }

        bgSwatches.forEach(swatch => swatch.addEventListener('click', () => applyBackground(swatch.dataset.bg)));
        bgCustom.addEventListener('change', () => applyBackground(bgCustom.value));

        function openPhoto(file) {
            photoError.textContent = '';
            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function() {
                if (cropSource) URL.revokeObjectURL(cropSource.src);
                cropSource = image;
                startCrop(image);
            };
            image.onerror = function() {
                URL.revokeObjectURL(url);
                setInputFile(acceptedPhoto);
                photoError.textContent = @json(__('This file is not a photo we can read.'));
            };
            image.src = url;
        }

        function checkPhoto() {
            const file = photoInput.files[0];
            if (!file) { setInputFile(acceptedPhoto); return; }  // picker cancelled: keep what was there
            if (!canSetFiles) {
                // Very old browsers: send the file as chosen; the server still checks the size.
                if (file.size > Number(photo.dataset.maxKb) * 1024) {
                    resetPhoto(@json(__('This photo is too large. Use one up to :size KB.', ['size' => \App\Rules\MaxImageSize::KB])));
                    return;
                }
                showPhoto(URL.createObjectURL(file));
                return;
            }
            setInputFile(acceptedPhoto);  // until the crop is confirmed
            openPhoto(file);
        }

        cropZoom.addEventListener('input', function() {
            if (!crop) return;
            const oldScale = crop.base * crop.zoom;
            const cx = (CROP_W / 2 - crop.x) / oldScale, cy = (CROP_H / 2 - crop.y) / oldScale;
            crop.zoom = parseFloat(cropZoom.value);
            const newScale = crop.base * crop.zoom;
            crop.x = CROP_W / 2 - cx * newScale;
            crop.y = CROP_H / 2 - cy * newScale;
            redrawCrop();
        });

        let drag = null;
        cropCanvas.addEventListener('pointerdown', function(event) {
            if (!crop) return;
            drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
            cropCanvas.setPointerCapture(event.pointerId);
        });
        cropCanvas.addEventListener('pointermove', function(event) {
            if (!drag || drag.id !== event.pointerId) return;
            const k = CROP_W / cropCanvas.getBoundingClientRect().width;
            crop.x += (event.clientX - drag.x) * k;
            crop.y += (event.clientY - drag.y) * k;
            drag.x = event.clientX; drag.y = event.clientY;
            redrawCrop();
        });
        ['pointerup', 'pointercancel'].forEach(type => cropCanvas.addEventListener(type, () => { drag = null; }));
        cropCanvas.addEventListener('keydown', function(event) {
            const moves = { ArrowLeft: [10, 0], ArrowRight: [-10, 0], ArrowUp: [0, 10], ArrowDown: [0, -10] };
            if (!crop || !moves[event.key]) return;
            event.preventDefault();
            crop.x += moves[event.key][0];
            crop.y += moves[event.key][1];
            redrawCrop();
        });

        cropDialog.querySelectorAll('[data-crop-cancel]').forEach(button => button.addEventListener('click', () => cropDialog.close()));

        cropDialog.querySelector('[data-crop-use]').addEventListener('click', function() {
            const out = document.createElement('canvas');
            out.width = CROP_W;
            out.height = CROP_H;
            try { drawCrop(out.getContext('2d'), 1); } catch (error) { console.error(error); photoError.textContent = @json(__('This photo could not be prepared. Try another one.')); cropDialog.close(); return; }
            // The frame is already copied to `out`, so close at once; the file is prepared in the background.
            cropDialog.close();
            // Lower the JPEG quality step by step until the file is under the size limit.
            (function encode(quality) {
                try { out.toBlob(function(blob) {
                    if (!blob) { photoError.textContent = @json(__('This photo could not be prepared. Try another one.')); cropDialog.close(); return; }
                    if (blob.size > CROP_MAX_BYTES && quality > 0.5) { encode(quality - 0.08); return; }
                    acceptedPhoto = new File([blob], 'photo.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                    setInputFile(acceptedPhoto);
                    photoError.textContent = '';
                    showPhoto(URL.createObjectURL(blob));
                    cropDialog.close();
                }, 'image/jpeg', quality); } catch (error) { console.error(error); photoError.textContent = @json(__('This photo could not be prepared. Try another one.')); cropDialog.close(); }
            })(0.92);
        });

        const viewDialog = document.getElementById(@json($prefix . 'PhotoView'));
        photo.querySelector('[data-photo-view]').addEventListener('click', function() {
            if (!photoImage.src) return;
            const view = viewDialog.querySelector('img');
            view.src = photoImage.src;
            view.alt = photoImage.alt;
            viewDialog.showModal();
        });
        viewDialog.querySelector('[data-view-close]').addEventListener('click', () => viewDialog.close());
        viewDialog.addEventListener('click', event => { if (event.target === viewDialog) viewDialog.close(); });

        photoInput.addEventListener('change', checkPhoto);
        photo.querySelector('[data-photo-upload]').addEventListener('click', () => photoInput.click());
        // With a photo showing, only the Upload icon opens the picker (the rest of the image is for the hover icons).
        photo.addEventListener('click', event => {
            if (photo.classList.contains('has-image') && !event.target.closest('[data-photo-upload]')) event.preventDefault();
        });
        // Edit: crop and change the background of the photo already chosen (its original), or of the saved one.
        editButton.addEventListener('click', function(event) {
            event.stopPropagation();
            if (cropSource) { startCrop(cropSource); return; }
            if (!savedPhoto) return;
            // The saved photo's URL is built from APP_URL, which can be another host than this page; a cross-origin
            // image would taint the canvas and block saving. Fetch it from this site's own path as a blob instead.
            const failed = () => { photoError.textContent = @json(__('This file is not a photo we can read.')); };
            fetch(new URL(savedPhoto, location.href).pathname, { credentials: 'same-origin' })
                .then(response => { if (!response.ok) throw new Error(response.status); return response.blob(); })
                .then(blob => {
                    const image = new Image();
                    image.onload = function() { cropSource = image; startCrop(image); };
                    image.onerror = failed;
                    image.src = URL.createObjectURL(blob);
                })
                .catch(failed);
        });
        editButton.hidden = !canSetFiles;
        photoActions.querySelector('[data-photo-undo]').addEventListener('click', () => resetPhoto());
        photoActions.querySelector('[data-photo-adjust]').addEventListener('click', () => { if (cropSource) startCrop(cropSource); });
        photoActions.querySelector('[data-photo-adjust]').hidden = !canSetFiles;

        ['dragenter', 'dragover'].forEach(type => photo.addEventListener(type, (event) => {
            event.preventDefault();
            photo.classList.add('is-dragover');
        }));
        ['dragleave', 'drop'].forEach(type => photo.addEventListener(type, () => photo.classList.remove('is-dragover')));
        photo.addEventListener('drop', (event) => {
            event.preventDefault();
            if (!event.dataTransfer.files.length) return;
            const transfer = new DataTransfer();
            transfer.items.add(event.dataTransfer.files[0]);
            photoInput.files = transfer.files;
            checkPhoto();
        });
    })();
</script>
