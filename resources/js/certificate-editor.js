// Certificate editor (pages/certificates/edit): live preview, placeholders, positioning.
const form = document.getElementById('certificateForm');
const paper = document.getElementById('certificatePaper');

if (form && paper) {
    const samples = JSON.parse(document.getElementById('certificateSamples').textContent);
    const wording = document.getElementById('template_body');
    const note = document.getElementById('unsavedNote');
    const one = (selector) => paper.querySelector(selector);

    const field = (path) => form.elements.namedItem(`layout_settings[${path.split('.').join('][')}]`);
    const value = (path) => field(path)?.value ?? '';
    // A visibility switch is a hidden 0 followed by a checkbox of the same name.
    const shown = (key) => form.querySelector(`input[type="checkbox"][name="layout_settings[visibility][${key}]"]`)?.checked ?? true;
    const style = (element, rules) => element && Object.assign(element.style, rules);
    const show = (element, visible) => element && (element.hidden = !visible);
    const px = (path) => `${value(path)}px`;
    const move = (key) => `translate(${value(`positions.${key}.x`) || 0}mm, ${value(`positions.${key}.y`) || 0}mm)`;
    const lineStyle = (prefix) => ({
        fontFamily: field(`${prefix}.font_family`) ? value(`${prefix}.font_family`) : '',
        fontSize: px(`${prefix}.font_size`),
        fontWeight: value(`${prefix}.font_weight`),
        color: value(`${prefix}.color`),
        textAlign: value(`${prefix}.text_align`),
    });

    const escape = (text) => text.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[c]));

    // Same shape as the server: blank lines split paragraphs, filled-in values are <strong>.
    const renderWording = () => {
        one('#certificatePreviewBody').innerHTML = wording.value.trim().split(/(?:\r?\n){2,}/)
            .filter((paragraph) => paragraph.trim() !== '')
            .map((paragraph) => `<p>${escape(paragraph.trim())
                .replace(/\{\{ [\w.]+ \}\}/g, (token) => (token in samples ? `<strong>${escape(samples[token])}</strong>` : token))
                .replace(/\r?\n/g, '<br>')}</p>`)
            .join('');
    };

    const zoom = document.getElementById('previewZoom');
    const stage = paper.parentElement;
    const fit = () => {
        if (zoom.value !== 'fit') {
            paper.style.zoom = zoom.value;
            return;
        }
        paper.style.zoom = 1;
        paper.style.zoom = Math.min(1, (stage.clientWidth - 24) / paper.offsetWidth) || 1;
    };

    const render = () => {
        renderWording();

        style(paper, {
            width: `${value('page.width')}mm`,
            height: `${value('page.height')}mm`,
            padding: ['top', 'right', 'bottom', 'left'].map((side) => `${value(`margins.${side}`)}mm`).join(' '),
            fontFamily: value('typography.font_family'),
            color: value('typography.font_color'),
        });

        const logo = one('.certificate-header-logo');
        style(logo, { width: px('header.logo.width'), height: px('header.logo.height') });
        ['bangla', 'english'].forEach((language) => {
            const { fontFamily, ...rules } = lineStyle(`header.${language}`);
            style(one(`.certificate-header-${language}`), rules);
        });
        // As printed: the English name takes the body font.
        style(one('.certificate-header-english'), { fontFamily: value('typography.font_family') });

        const watermark = one('.cert-paper__watermark');
        show(watermark, shown('watermark'));
        style(watermark, {
            width: `${value('watermark.size')}%`,
            opacity: value('watermark.opacity'),
            transform: `translate(calc(-50% + ${value('positions.watermark.x') || 0}mm), calc(-50% + ${value('positions.watermark.y') || 0}mm))`,
        });

        const title = one('.cert-paper__title');
        show(title, shown('title'));
        style(title, { textAlign: value('typography.title_text_align'), transform: move('title') });
        title.firstElementChild.textContent = document.getElementById('certificateName').value;
        style(title.firstElementChild, {
            fontFamily: value('typography.title_font_family'),
            fontSize: px('typography.title_size'),
            fontWeight: value('typography.title_font_weight'),
            color: value('typography.title_color'),
            backgroundColor: value('typography.title_background'),
            border: `${value('typography.title_border_width')}px ${value('typography.title_border_style')} ${value('typography.title_border_color')}`,
            padding: ['top', 'right', 'bottom', 'left'].map((side) => px(`typography.title_padding_${side}`)).join(' '),
            letterSpacing: px('typography.title_letter_spacing'),
            textTransform: value('typography.title_text_transform'),
        });

        const body = one('.cert-paper__body');
        show(body, shown('body'));
        style(body, {
            fontSize: px('typography.body_size'),
            fontWeight: value('typography.font_weight'),
            lineHeight: value('typography.line_height'),
            textAlign: value('typography.text_align'),
            transform: move('body'),
        });
        body.querySelectorAll('strong').forEach((element) => style(element, {
            fontFamily: value('typography.placeholder_font_family'),
            fontSize: px('typography.placeholder_font_size'),
            fontWeight: value('typography.placeholder_font_weight'),
            color: value('typography.placeholder_color'),
        }));

        style(one('.cert-paper__bottom'), { transform: move('bottom') });
        const lines = {
            reason: ['.cert-paper__reason', 'footer.reason'],
            principal: ['.cert-paper__principal', 'footer.principal'],
            label: ['.cert-paper__label', 'footer.principal_label'],
            school: ['.cert-paper__school', 'footer.school_name'],
            phone: ['.cert-paper__phone', 'footer.contact_number'],
        };
        Object.values(lines).forEach(([selector, prefix]) => style(one(selector), lineStyle(prefix)));
        show(one('.cert-paper__reason'), shown('reason'));
        show(one('.cert-paper__principal'), shown('principal'));
        show(one('.cert-paper__name'), shown('principal_name'));
        show(one('.cert-paper__school'), shown('school_name'));
        show(one('.cert-paper__phone'), shown('contact_number'));

        fit();
    };

    let dirty = false;
    const markDirty = (isDirty = true) => {
        dirty = isDirty;
        note.hidden = !isDirty;
    };
    const changed = (event) => {
        if (event.target.id === 'placeholderSearch' || 'ignore' in event.target.dataset) return;
        markDirty();
        render();
    };
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (event) => {
        if (dirty) event.preventDefault();
    });
    function openTab(name) {
        form.querySelectorAll('[data-editor-tab]').forEach((tab) => {
            const active = tab.dataset.editorTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        form.querySelectorAll('[data-editor-panel]').forEach((panel) => { panel.hidden = panel.dataset.editorPanel !== name; });
    }
    form.querySelectorAll('[data-editor-tab]').forEach((tab) => tab.addEventListener('click', () => openTab(tab.dataset.editorTab)));

    // Placeholders
    form.querySelectorAll('[data-token]').forEach((chip) => chip.addEventListener('click', () => {
        const { selectionStart: start, selectionEnd: end, value: text } = wording;
        const before = text.slice(0, start);
        const after = text.slice(end);
        const insert = `${before && !/\s$/.test(before) ? ' ' : ''}${chip.dataset.token}${after && !/^[\s.,;:!?)]/.test(after) ? ' ' : ''}`;
        wording.setRangeText(insert, start, end, 'end');
        wording.focus();
        wording.dispatchEvent(new Event('input', { bubbles: true }));
    }));
    const search = document.getElementById('placeholderSearch');
    // Enter would otherwise submit the form and save the certificate.
    search.addEventListener('keydown', (event) => event.key === 'Enter' && event.preventDefault());
    search.addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();
        form.querySelectorAll('[data-token]').forEach((chip) => {
            chip.hidden = !`${chip.textContent} ${chip.title} ${chip.dataset.token}`.toLowerCase().includes(query);
        });
    });

    // Positioning
    const picker = document.getElementById('positionElement');
    const inputs = { x: document.getElementById('positionX'), y: document.getElementById('positionY') };
    const stored = (key, axis) => form.querySelector(`[data-position="${key}"][data-axis="${axis}"]`);
    const block = (key) => one(`[data-certificate-draggable="${key}"]`);
    const select = (key) => {
        if (!block(key)) return;
        picker.value = key;
        paper.querySelectorAll('[data-certificate-draggable]').forEach((element) => element.classList.toggle('is-selected', element.dataset.certificateDraggable === key));
        Object.entries(inputs).forEach(([axis, input]) => { input.value = stored(key, axis).value || 0; });
    };
    const place = (key, position) => {
        Object.entries(position).forEach(([axis, mm]) => {
            stored(key, axis).value = Math.round(Math.min(100, Math.max(-100, mm)) * 10) / 10;
        });
        markDirty();
        render();
        select(key);
    };
    const at = (key, axis) => parseFloat(stored(key, axis).value) || 0;
    const pixelsPerMm = () => paper.getBoundingClientRect().width / (parseFloat(value('page.width')) || 210);

    picker.addEventListener('change', () => select(picker.value));
    Object.entries(inputs).forEach(([axis, input]) => input.addEventListener('change', () => place(picker.value, { [axis]: parseFloat(input.value) || 0 })));
    document.getElementById('positionReset').addEventListener('click', () => place(picker.value, { x: 0, y: 0 }));

    form.querySelectorAll('[data-align]').forEach((button) => button.addEventListener('click', () => {
        const key = picker.value;
        const element = block(key);
        if (!element) return;
        const scale = pixelsPerMm();
        const page = paper.getBoundingClientRect();
        // The title's wrapper spans the page; line up the visible box inside it.
        const box = (key === 'title' ? element.firstElementChild : element).getBoundingClientRect();
        const margin = (side) => (parseFloat(value(`margins.${side}`)) || 0) * scale;
        const horizontal = ['left', 'center', 'right'].includes(button.dataset.align);
        const [start, size, length] = horizontal
            ? [page.left + margin('left'), page.width - margin('left') - margin('right'), box.width]
            : [page.top + margin('top'), page.height - margin('top') - margin('bottom'), box.height];
        const share = { left: 0, top: 0, center: 0.5, middle: 0.5, right: 1, bottom: 1 }[button.dataset.align];
        const axis = horizontal ? 'x' : 'y';
        place(key, { [axis]: at(key, axis) + (start + (size - length) * share - (horizontal ? box.left : box.top)) / scale });
    }));

    paper.querySelectorAll('[data-certificate-draggable]').forEach((element) => {
        const key = element.dataset.certificateDraggable;
        element.addEventListener('focus', () => select(key));
        element.addEventListener('keydown', (event) => {
            const step = event.shiftKey ? 5 : 1;
            const moves = { ArrowLeft: ['x', -step], ArrowRight: ['x', step], ArrowUp: ['y', -step], ArrowDown: ['y', step] };
            if (!moves[event.key]) return;
            event.preventDefault();
            const [axis, delta] = moves[event.key];
            place(key, { [axis]: at(key, axis) + delta });
        });
        element.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            // preventDefault also stops the focus the arrow keys need.
            element.focus({ preventScroll: true });
            select(key);
            const origin = { x: at(key, 'x'), y: at(key, 'y') };
            const scale = pixelsPerMm();
            const drag = (move) => place(key, { x: origin.x + (move.clientX - event.clientX) / scale, y: origin.y + (move.clientY - event.clientY) / scale });
            const stop = () => {
                window.removeEventListener('pointermove', drag);
                window.removeEventListener('pointerup', stop);
                window.removeEventListener('pointercancel', stop);
            };
            window.addEventListener('pointermove', drag);
            window.addEventListener('pointerup', stop);
            window.addEventListener('pointercancel', stop);
        });
    });

    zoom.addEventListener('change', fit);
    window.addEventListener('resize', fit);
    render();
    select('title');
    if ('unsaved' in form.dataset) markDirty();
}
