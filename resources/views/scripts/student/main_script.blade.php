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
        const documentText = {
            none: @json(__('Not uploaded')),
            saved: @json(__('Uploaded')),
            removing: @json(__('Will be removed when you save')),
            remove: @json(__('Remove')),
            undo: @json(__('Undo')),
            type: @json(__('Use a PDF, JPG or PNG file.')),
            size: @json(__('This file is too large. Use one up to :size MB.', ['size' => \App\Models\Student::DOCUMENT_MAX_KB / 1024])),
        };

        document.querySelectorAll('[data-doc]').forEach((row) => {
            const input = row.querySelector('input[type="file"]');
            const meta = row.querySelector('[data-doc-meta]');
            const error = row.querySelector('[data-doc-error]');
            const removeButton = row.querySelector('[data-doc-remove]');
            const removeFlag = row.querySelector('[data-doc-remove-flag]');
            const hasSaved = row.dataset.hasFile === '1';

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

            input.addEventListener('change', () => {
                const file = input.files[0];
                error.textContent = '';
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
            });

            removeButton.addEventListener('click', () => {
                error.textContent = '';
                if (input.files.length) {
                    input.value = '';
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
