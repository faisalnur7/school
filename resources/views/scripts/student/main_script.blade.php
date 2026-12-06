{{-- Behaviour of the student form (pages/students/form): create, admission and edit pages. --}}
<script>
    $(document).ready(function() {
        const isEdit = @json(isset($student));
        const hasErrors = @json(isset($errors) && $errors->any());
        const refresh = ($select) => { if (window.refreshSelect2) refreshSelect2($select); };

        // ============= PRESETS (add form only) =============

        const presetKey = 'student_form_presets';
        const presetFields = [
            'academic_session_id', 'school_class_id', 'section_id', 'group_id',
            'gender', 'religion', 'blood_group',
            'present_division_id', 'present_district_id', 'present_police_station_id',
            'present_post_office_id', 'present_address'
        ];

        // Sets values without firing "change", which would reload the dependent lists and drop the
        // values set here. The address lists start with only the selected parent's options, so the
        // saved district, police station and post office are set as each list loads (load_location).
        const presetAddressChain = [
            ['present_district_id', (id, $list, done) => loadDistricts(id, $list, done)],
            ['present_police_station_id', (id, $list, done) => loadPoliceStations(id, $list, done)],
            ['present_post_office_id', (id, $list, done) => loadPostOffices(id, $list, done)],
        ];

        function setPresetValue(name, value) {
            const $field = $(`[name="${name}"]`);
            if (!$field.length || $field.val() || !value) return false;
            $field.val(value);
            if ($field.is('select')) refresh($field);
            return $field.val() === String(value);
        }

        function loadPresetAddress(preset, parentName, step = 0) {
            if (step >= presetAddressChain.length || !preset[presetAddressChain[step][0]]) return;
            const [name, load] = presetAddressChain[step];
            const $list = $(`[name="${name}"]`);
            if (!$list.length || $list.val()) return;
            load($(`[name="${parentName}"]`).val(), $list, () => {
                if (setPresetValue(name, preset[name])) loadPresetAddress(preset, name, step + 1);
            });
        }

        function loadPreset() {
            let preset = null;
            try { preset = JSON.parse(localStorage.getItem(presetKey)); } catch (e) { /* ignore a broken preset */ }
            if (!preset) return;

            const chained = presetAddressChain.map(([name]) => name);
            presetFields
                .filter(name => !chained.includes(name))
                .forEach(name => setPresetValue(name, preset[name]));

            if (preset.present_division_id && $('[name="present_division_id"]').val() === String(preset.present_division_id)) {
                loadPresetAddress(preset, 'present_division_id');
            }
        }

        $('#savePresetBtn').on('click', function() {
            const preset = {};
            presetFields.forEach(name => {
                const value = $(`[name="${name}"]`).val();
                if (value) preset[name] = value;
            });

            if ($.isEmptyObject(preset)) {
                toastr.warning(@json(__('Nothing selected to save')));
                return;
            }

            localStorage.setItem(presetKey, JSON.stringify(preset));
            toastr.success(@json(__('Preset saved')));
        });

        $('#clearPresetBtn').on('click', function() {
            localStorage.removeItem(presetKey);
            toastr.info(@json(__('Preset cleared')));
        });

        // ============= NEXT ROLL & STUDENT ID (add form only) =============

        let rollRequest = null;

        function fetchNextRollAndCid() {
            const data = {
                academic_session_id: $('#academicSessionSelect').val(),
                school_class_id: $('#classSelect').val(),
                section_id: $('#sectionSelect').val(),
                group_id: $('#groupSelect').val() || ''
            };

            if (rollRequest) rollRequest.abort();
            if (!data.academic_session_id || !data.school_class_id || !data.section_id) {
                $('#roll').val('');
                return;
            }

            rollRequest = $.get("{{ route('get_next_roll_cid') }}", data, function(response) {
                $('#roll').val(response.roll);
                $('#student_cid').val(response.student_cid);
            });
        }

        if (!isEdit) {
            // After a failed save, leave what the user had chosen alone.
            if (!hasErrors) loadPreset();
            // Choosing a class reloads its sections, which then fires "change" on the section list.
            $('#academicSessionSelect, #sectionSelect, #groupSelect').on('change', fetchNextRollAndCid);
            fetchNextRollAndCid();
        }

        // ============= GUARDIAN =============

        function toggleGuardian() {
            const isOther = $('input[name="guardian_type"]:checked').val() === '3';
            $('#guardianInfoFields').prop('hidden', !isOther);

            // Keep the row when there is a saved scan, so it can still be viewed or removed.
            $('[data-guardian-doc]').each(function() {
                const show = isOther || this.dataset.hasFile === '1';
                this.hidden = !show;
                $(this).find('input[type="file"]').prop('disabled', !show);
            });
        }

        $('input[name="guardian_type"]').on('change', toggleGuardian);
        toggleGuardian();

        // ============= ETHNIC GROUP / DISABILITY TYPES (only for "Yes") =============

        // A hidden field is also disabled: the browser won't block the submit on a hidden required
        // field, and the server clears these values when the answer is No.
        function showYesField(field, shown) {
            $(field).prop('hidden', !shown).find('select, input, textarea').prop('disabled', !shown);
        }

        function toggleYesDetails() {
            showYesField('#ethnicGroupField', $('#isEthnicMinority').val() === '1');
            showYesField('#disabilityTypesField', $('#disableSelect').val() === '1');
            showYesField('#stipendProgrammeField', $('#isStipendHolder').val() === '1');
        }

        $('#isEthnicMinority, #disableSelect, #isStipendHolder').on('change', toggleYesDetails);

        // ============= SHIFT / VERSION (read-only, from the section) =============

        function showSectionShiftVersion() {
            const option = $('#sectionSelect option:selected');
            const parts = [option.attr('data-shift'), option.attr('data-version')].filter(Boolean);
            $('#sectionSelect_hint').text(@json(__('Shift · version')) + ': ' + (parts.length ? parts.join(' · ') : '—'));
        }

        $('#sectionSelect').on('change', showSectionShiftVersion);
        toggleYesDetails();

        // ============= SAME ADDRESS (edit form) =============

        @isset($student)
            @php
                $addressParts = ['division_id', 'district_id', 'police_station_id', 'post_office_id', 'union_ward', 'village', 'address'];
                $presentAddress = array_map(fn ($part) => (string) $student->{'present_' . $part}, $addressParts);
                $permanentAddress = array_map(fn ($part) => (string) $student->{'permanent_' . $part}, $addressParts);
                $hasPresentAddress = array_filter($presentAddress) !== [];
            @endphp
            @if ($hasPresentAddress && $presentAddress === $permanentAddress)
                if (!hasErrors) {
                    $('#same_address').prop('checked', true);
                    $('#permanent_address_section').addClass('student-address-synced').prop('inert', true);
                }
            @elseif ($hasPresentAddress && array_filter($permanentAddress) === [])
                if (!hasErrors) {
                    $('#same_address').prop('checked', true);
                    // After the layout has set up Select2, which keeps the first option's text as its placeholder.
                    setTimeout(() => window.handleSameAddressChange(false), 0);
                }
            @endif
        @endisset

        // ============= PHOTO =============

        const photo = document.getElementById('studentImageDropzone');
        const photoInput = document.getElementById('studentImageInput');
        const photoImage = photo.querySelector('img');
        const photoError = document.getElementById('studentImageError');
        const photoActions = document.querySelector('.ds-photo__actions');
        const savedPhoto = photo.dataset.existingImageUrl || '';
        let photoUrl = null;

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
            acceptedPhoto = null;
            photoError.textContent = message || '';
            showPhoto(null);
        }

        // Every new photo goes through the crop step and is saved as a 300 × 450 JPEG under MaxImageSize::KB.
        // The cropped file is what the form sends; the original is kept only so "Adjust crop" can start again.
        const CROP_W = 300, CROP_H = 450, CROP_MAX_BYTES = {{ \App\Rules\MaxImageSize::KB - 5 }} * 1024;
        const cropDialog = document.getElementById('studentPhotoCrop');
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
            bgStatus.textContent = segmenter ? @json(__('Finding the student…')) : @json(__('Loading the background tool (first time only)…'));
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
            drawCrop(out.getContext('2d'), 1);
            // Lower the JPEG quality step by step until the file is under the size limit.
            (function encode(quality) {
                out.toBlob(function(blob) {
                    if (!blob) { photoError.textContent = @json(__('This photo could not be prepared. Try another one.')); cropDialog.close(); return; }
                    if (blob.size > CROP_MAX_BYTES && quality > 0.5) { encode(quality - 0.08); return; }
                    acceptedPhoto = new File([blob], 'photo.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                    setInputFile(acceptedPhoto);
                    photoError.textContent = '';
                    showPhoto(URL.createObjectURL(blob));
                    cropDialog.close();
                }, 'image/jpeg', quality);
            })(0.92);
        });

        photoInput.addEventListener('change', checkPhoto);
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

        // ============= DOCUMENTS =============

        const maxDocumentKb = {{ \App\Models\Student::DOCUMENT_MAX_KB }};
        const maxImageKb = {{ \App\Rules\MaxImageSize::KB }};
        const documentText = {
            none: @json(__('Not uploaded')),
            saved: @json(__('Uploaded')),
            removing: @json(__('Will be removed when you save')),
            remove: @json(__('Remove')),
            undo: @json(__('Undo')),
            type: @json(__('Use a PDF, JPG or PNG file.')),
            size: @json(__('This file is too large. Use one up to :size MB.', ['size' => \App\Models\Student::DOCUMENT_MAX_KB / 1024])),
            imageSize: @json(__('This photo could not be made smaller than :size KB. Use a smaller one.', ['size' => \App\Rules\MaxImageSize::KB])),
            preparing: @json(__('Preparing the photo…')),
            reading: @json(__('Reading the document…')),
            filled: @json(__('Filled in: :fields. Check them against the document.')),
            same: @json(__('Same as the form: :fields.')),
            missing: @json(__('Could not read: :fields. Please type what is missing.')),
            different: @json(__(':field: the document shows “:value”, but the form is different.')),
            use: @json(__('Use this')),
            check: @json(__('From the document. Please check.')),
            retry: @json(__('Try again')),
            unreadable: @json(__('This file is not a photo we can read.')),
            busy: @json(__('Too many documents at once. Wait a minute, or type the details.')),
            failed: @json(__('Could not read this document. Please type the details.')),
            wait: @json(__('A document is still being read. Wait a moment, or save again to continue without it.')),
        };
        // Differences in case, spaces and punctuation don't make it another name, number or address.
        const comparable = (value) => value.toLowerCase().replace(/[^\p{L}\p{M}\p{N}]+/gu, '');
        const isPdf = (file) => /\.pdf$/i.test(file.name);

        // Phone photos are several MB; a smaller JPEG is still sharp enough to read.
        async function shrinkPhoto(file, maxSide, quality = 0.88) {
            const image = await createImageBitmap(file);
            const scale = Math.min(1, maxSide / Math.max(image.width, image.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(image.width * scale);
            canvas.height = Math.round(image.height * scale);
            const context = canvas.getContext('2d');
            // JPEG has no transparency; without this, see-through parts turn black.
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            image.close();
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
            if (!blob) throw new Error('Could not convert the photo');
            return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        }

        // Photos are stored at most maxImageKb in size: the largest and sharpest version that fits, or null if none does.
        async function fitPhoto(file) {
            for (const side of [2000, 1600, 1300, 1000]) {
                for (const quality of [0.85, 0.72, 0.6]) {
                    const smaller = await shrinkPhoto(file, side, quality);
                    if (smaller.size <= maxImageKb * 1024) return smaller;
                }
            }
            return null;
        }

        // The photo as chosen, by the smaller copy that is stored: the scan reads the sharper original.
        const originals = new WeakMap();

        async function readDocument(file, type) {
            const body = new FormData();
            body.append('_token', document.querySelector('#studentForm [name="_token"]').value);
            body.append('type', type);
            try {
                body.append('file', isPdf(file) ? file : await shrinkPhoto(originals.get(file) ?? file, 1600));
            } catch (e) {
                return { message: documentText.unreadable };
            }
            try {
                const response = await fetch(@json(route('students.scan-document')), { method: 'POST', headers: { Accept: 'application/json' }, body });
                if (response.status === 429) return { message: documentText.busy, retry: true };
                const data = await response.json();
                if (response.ok) return { found: data };
                return {
                    message: [422, 503].includes(response.status) && data.message ? data.message : documentText.failed,
                    retry: response.status !== 422 && data.retry !== false,
                };
            } catch (e) {
                return { message: documentText.failed, retry: true };
            }
        }

        // The fields that documents can fill, by id. Two documents can fill the same one (a parent's name).
        const scanTargets = {};
        function scanTarget(id) {
            // Looked up at the first scan: the layout replaces date inputs after this script has run.
            if (scanTargets[id]) return scanTargets[id];
            const field = document.getElementById(id);
            const hint = document.createElement('p');
            hint.className = 'ds-field__hint';
            hint.textContent = documentText.check;
            hint.hidden = true;
            field.closest('.ds-field').append(hint);

            const target = { field };
            let fills = []; // { row, value } of the documents that filled the field, latest last
            let typed = ''; // what the field held before them
            const set = (value) => {
                field.value = value;
                if (field.matches('select')) {
                    refresh($(field));
                } else if ($(field).data('datepicker')) {
                    $(field).datepicker('update');
                    field.dispatchEvent(new Event('blur')); // copies the date to the hidden input that is saved
                }
            };
            const release = () => { fills = []; hint.hidden = true; };
            target.fill = (row, value) => {
                if (field.closest('[inert]')) { // the permanent address, locked to the present one
                    $('#same_address').prop('checked', false);
                    window.handleSameAddressChange(false);
                }
                if (!fills.length) typed = field.value;
                const kept = fills.filter((fill) => fill.row !== row);
                set(value);
                fills = [...kept, { row, value }];
                hint.hidden = false;
            };
            target.undo = (row) => {
                if (!fills.some((fill) => fill.row === row)) return;
                const kept = fills.filter((fill) => fill.row !== row);
                // Back to what the other document says, or to what was there before,
                // unless "same address" has changed the field since.
                if (field.value === fills[fills.length - 1].value) set(kept.length ? kept[kept.length - 1].value : typed);
                fills = kept;
                hint.hidden = !kept.length;
            };
            $(field).on(field.matches('select') ? 'change' : 'input changeDate', release);
            return scanTargets[id] = target;
        }

        // Fills in what an uploaded document says. Returns what to call when the row's file changes.
        function setUpScan(row, input) {
            const status = row.querySelector('[data-doc-scan]');
            if (!status) return () => {};
            const fields = Object.entries(JSON.parse(row.dataset.scanFields));

            const say = (text, buttonText, action) => {
                const line = document.createElement('div');
                line.textContent = text;
                if (buttonText) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'ds-btn ds-btn--secondary ds-btn--sm';
                    button.textContent = buttonText;
                    button.addEventListener('click', () => action(line));
                    line.append(document.createElement('br'), button);
                }
                status.append(line);
            };
            const list = (text, labels) => text.replace(':fields', () => labels.join(', '));

            const show = (found) => {
                const filled = [], same = [], missing = [], different = [];
                fields.forEach(([key, [id, label]]) => {
                    const target = scanTarget(id);
                    const value = found[key];
                    if (!value) {
                        missing.push(label);
                    } else if (target.field.value.trim() && comparable(target.field.value) === comparable(value)) {
                        same.push(label);
                    } else if (!target.field.value.trim() && !target.field.closest('[inert]')) {
                        target.fill(row, value);
                        filled.push(label);
                    } else {
                        different.push({ target, label, value });
                    }
                });

                if (filled.length) say(list(documentText.filled, filled));
                if (same.length) say(list(documentText.same, same));
                if (missing.length) say(list(documentText.missing, missing));
                // Never replace something typed or saved without asking.
                different.forEach(({ target, label, value }) => {
                    const shown = target.field.matches('select') ? target.field.querySelector(`option[value="${CSS.escape(value)}"]`).text : value;
                    say(documentText.different.replace(':field', () => label).replace(':value', () => shown), documentText.use, (line) => {
                        target.fill(row, value);
                        line.textContent = list(documentText.filled, [label]);
                        target.field.focus();
                    });
                });
            };

            const scan = async () => {
                // What was filled in came from a file that is no longer chosen.
                Object.values(scanTargets).forEach((target) => target.undo(row));
                status.textContent = '';

                const file = input.files[0];
                if (!file) return;

                status.textContent = documentText.reading;
                reading.add(row);
                const { found, message, retry } = await readDocument(file, row.dataset.scanType);
                if (input.files[0] !== file) return; // changed or removed meanwhile; that change has its own scan
                reading.delete(row);

                status.textContent = '';
                if (found) show(found);
                else say(message, retry ? documentText.retry : null, scan);
            };

            return scan;
        }

        // Rows whose file is still being prepared or read. Saving then would miss what it says, so warn once.
        const reading = new Set();
        let warnedReading = false;
        document.getElementById('studentForm').addEventListener('submit', (event) => {
            if (!reading.size || warnedReading) return;
            event.preventDefault();
            warnedReading = true;
            toastr.warning(documentText.wait);
        });

        document.querySelectorAll('[data-doc]').forEach((row) => {
            const input = row.querySelector('input[type="file"]');
            const meta = row.querySelector('[data-doc-meta]');
            const error = row.querySelector('[data-doc-error]');
            const removeButton = row.querySelector('[data-doc-remove]');
            const removeFlag = row.querySelector('[data-doc-remove-flag]');
            const hasSaved = row.dataset.hasFile === '1';
            const scan = setUpScan(row, input);

            const render = () => {
                const file = input.files[0];
                const removing = !file && removeFlag?.value === '1';
                row.classList.toggle('is-removing', removing);
                row.classList.toggle('is-done', !!file || (hasSaved && !removing));
                meta.textContent = file
                    ? `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`
                    : (removing ? documentText.removing : (hasSaved ? documentText.saved : documentText.none));
                removeButton.hidden = !file && !hasSaved;
                // With a new file chosen, or a removal pending, the button takes that back.
                removeButton.textContent = removing || (file && hasSaved) ? documentText.undo : documentText.remove;
            };

            input.addEventListener('change', async () => {
                let file = input.files[0];
                error.textContent = '';
                reading.delete(row);

                if (file && file.size > maxImageKb * 1024 && /\.(jpe?g|png)$/i.test(file.name)) {
                    meta.textContent = documentText.preparing;
                    reading.add(row);
                    const smaller = await fitPhoto(file).catch(() => null);
                    if (input.files[0] !== file) return;
                    reading.delete(row);
                    if (!smaller) {
                        error.textContent = documentText.imageSize;
                        input.value = '';
                        render();
                        scan();
                        return;
                    }
                    originals.set(smaller, file);
                    const transfer = new DataTransfer();
                    transfer.items.add(smaller);
                    input.files = transfer.files;
                    file = input.files[0];
                }

                if (file && !/\.(pdf|jpe?g|png)$/i.test(file.name)) {
                    error.textContent = documentText.type;
                    input.value = '';
                } else if (file && file.size > maxDocumentKb * 1024) {
                    error.textContent = documentText.size;
                    input.value = '';
                } else if (file && removeFlag) {
                    removeFlag.value = '0';
                }
                render();
                scan();
            });

            removeButton.addEventListener('click', () => {
                error.textContent = '';
                if (input.files.length) {
                    input.value = '';
                    reading.delete(row);
                    scan();
                } else if (removeFlag) {
                    removeFlag.value = removeFlag.value === '1' ? '0' : '1';
                }
                render();
            });
        });

        // ============= SERVER-SIDE ERRORS =============

        function focusField(name) {
            const field = document.querySelector(`[data-field="${CSS.escape(name)}"]`);
            if (!field) return;
            field.scrollIntoView({ block: 'center' });
            // Select2 and the date picker hide the original control and show their own.
            const control = Array.from(field.querySelectorAll('.select2-selection, input:not([type="hidden"]), textarea, select'))
                .find(el => !el.classList.contains('select2-hidden-accessible') && el.style.display !== 'none');
            control?.focus({ preventScroll: true });
        }

        const errorLinks = document.querySelectorAll('[data-error-field]');
        errorLinks.forEach(link => link.addEventListener('click', (event) => {
            event.preventDefault();
            focusField(link.dataset.errorField);
        }));
        // Wait for the layout to set up Select2 and the date picker.
        if (errorLinks.length) setTimeout(() => focusField(errorLinks[0].dataset.errorField), 0);
    });
</script>
