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

        // Sets values without firing "change": the lists are complete when the page loads, and the
        // change handlers would reload the dependent lists and drop the values set here.
        function loadPreset() {
            let preset = null;
            try { preset = JSON.parse(localStorage.getItem(presetKey)); } catch (e) { /* ignore a broken preset */ }
            if (!preset) return;

            presetFields.forEach(name => {
                const $field = $(`[name="${name}"]`);
                if ($field.length && !$field.val() && preset[name]) {
                    $field.val(preset[name]);
                    if ($field.is('select')) refresh($field);
                }
            });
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

        // ============= SAME ADDRESS (edit form) =============

        @isset($student)
            @php
                $addressParts = ['division_id', 'district_id', 'police_station_id', 'post_office_id', 'address'];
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
            photoError.textContent = message || '';
            showPhoto(null);
        }

        function checkPhoto() {
            const file = photoInput.files[0];
            if (!file) { resetPhoto(); return; }
            if (file.size > Number(photo.dataset.maxKb) * 1024) {
                resetPhoto(@json(__('This photo is too large. Use one up to 200 KB.')));
                return;
            }

            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function() {
                if (photoInput.files[0] !== file) { URL.revokeObjectURL(url); return; }
                const { minWidth, maxWidth, minHeight, maxHeight } = photo.dataset;
                const width = image.naturalWidth, height = image.naturalHeight;
                if (width < +minWidth || width > +maxWidth || height < +minHeight || height > +maxHeight) {
                    URL.revokeObjectURL(url);
                    resetPhoto(@json(__('The photo must be 290–300 px wide and 440–450 px tall. This one is :size.')).replace(':size', `${width}×${height}`));
                    return;
                }
                photoError.textContent = '';
                showPhoto(url);
            };
            image.onerror = function() {
                URL.revokeObjectURL(url);
                if (photoInput.files[0] === file) resetPhoto(@json(__('This file is not a photo we can read.')));
            };
            image.src = url;
        }

        photoInput.addEventListener('change', checkPhoto);
        photoActions.querySelector('[data-photo-undo]').addEventListener('click', () => resetPhoto());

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
