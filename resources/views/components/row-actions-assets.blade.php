{{--
    Shared styles + behaviour for <x-row-actions>. Included once by layouts.master.

    The open menu is moved to <body> and positioned with position: fixed, so table
    wrappers with overflow (table-responsive, phone cards) never clip it. It opens
    below the button, right-aligned, and flips above when there is no room below.
    Closes on outside click, Escape, Tab, scroll and resize. Arrow keys move between items.
--}}
<style>
    .row-actions { display: inline-flex; position: relative; vertical-align: middle; }
    .row-actions__toggle {
        width: 34px; height: 34px; padding: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid var(--c-border); border-radius: 8px;
        background: var(--c-surface); color: var(--c-text-muted);
        font-size: 14px; line-height: 1; cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }
    .row-actions__toggle:hover,
    .row-actions__toggle[aria-expanded="true"] {
        background: var(--c-surface-muted); color: var(--c-text); border-color: var(--c-slate-300);
    }
    .row-actions__toggle:focus { outline: none; }
    .row-actions__toggle:focus-visible { box-shadow: 0 0 0 3px var(--c-focus); }

    .row-actions__menu {
        position: fixed; top: 0; left: 0; z-index: 1039; /* above the fixed header (1034), below modals (1040+) */
        min-width: 168px; padding: 4px;
        background: var(--c-surface); border: 1px solid var(--c-border); border-radius: 10px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, .12), 0 2px 6px rgba(15, 23, 42, .06);
        text-align: left;
    }
    .row-actions__menu[hidden] { display: none !important; }
    .row-actions__form { margin: 0 !important; display: block !important; }
    .row-actions__menu > * + .row-actions__form--danger,
    .row-actions__menu > :not(.row-actions__item--danger) + .row-actions__item--danger {
        margin-top: 4px !important; padding-top: 4px; border-top: 1px solid var(--c-border);
    }
    .row-actions__item {
        display: flex; align-items: center; gap: 10px; width: 100%;
        padding: 8px 10px; margin: 0; border: 0; border-radius: 6px;
        background: transparent; color: var(--c-text) !important;
        font-size: 14px; font-weight: 500; line-height: 1.3;
        text-align: left; text-decoration: none !important; white-space: nowrap; cursor: pointer;
    }
    .row-actions__item i { width: 16px; text-align: center; color: var(--c-text-muted); font-size: 13px; }
    .row-actions__item:hover,
    .row-actions__item:focus { background: var(--c-surface-muted); outline: none; }
    .row-actions__item--danger,
    .row-actions__item--danger i { color: var(--c-danger) !important; }
    .row-actions__item--danger:hover,
    .row-actions__item--danger:focus { background: var(--c-danger-soft); }

    html[data-theme='dark'] .row-actions__toggle:hover,
    html[data-theme='dark'] .row-actions__toggle[aria-expanded="true"] { border-color: var(--c-slate-600); }
    html[data-theme='dark'] .row-actions__menu { box-shadow: 0 12px 28px rgba(0, 0, 0, .5); }

    @media (max-width: 767.98px) {
        .row-actions__toggle { width: 40px; height: 40px; }
        .row-actions__item { padding: 11px 12px; font-size: 15px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .row-actions__toggle { transition: none; }
    }
</style>
<script>
(function () {
    if (window.__rowActions) { return; }
    window.__rowActions = true;

    var open = null; // { root, toggle, menu }

    function menuOf(root) {
        if (!root._rowMenu) { root._rowMenu = root.querySelector('.row-actions__menu'); }
        return root._rowMenu;
    }

    function items() {
        return open ? Array.prototype.slice.call(open.menu.querySelectorAll('[role="menuitem"]:not([disabled])')) : [];
    }

    function place() {
        var r = open.toggle.getBoundingClientRect(), m = open.menu;
        var vw = document.documentElement.clientWidth, vh = window.innerHeight;
        var mw = m.offsetWidth, mh = m.offsetHeight, gap = 4, pad = 8;
        var left = r.right - mw;
        if (left < pad) { left = Math.min(r.left, vw - mw - pad); }
        left = Math.max(pad, left);
        var top = r.bottom + gap;
        if (top + mh > vh - pad && r.top - gap - mh >= pad) { top = r.top - gap - mh; }
        m.style.left = Math.round(left) + 'px';
        m.style.top = Math.round(top) + 'px';
    }

    function close(returnFocus) {
        if (!open) { return; }
        var o = open; open = null;
        o.menu.hidden = true;
        o.toggle.setAttribute('aria-expanded', 'false');
        o.root.appendChild(o.menu);
        if (returnFocus) { o.toggle.focus(); }
    }

    function show(root, focusLast) {
        var toggle = root.querySelector('[data-row-actions-toggle]');
        open = { root: root, toggle: toggle, menu: menuOf(root) };
        document.body.appendChild(open.menu);
        open.menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        place();
        var list = items(), target = focusLast ? list[list.length - 1] : list[0];
        if (target) { target.focus({ preventScroll: true }); }
    }

    document.addEventListener('click', function (e) {
        var toggle = e.target.closest && e.target.closest('[data-row-actions-toggle]');
        if (toggle) {
            e.preventDefault();
            var root = toggle.closest('[data-row-actions]');
            var wasOpen = open && open.root === root;
            close(false);
            if (!wasOpen) { show(root, false); }
            return;
        }
        if (open && open.menu.contains(e.target)) {
            // Let the link / submit / modal trigger run first, then put the menu back.
            if (e.target.closest('[role="menuitem"]')) { setTimeout(function () { close(false); }, 0); }
            return;
        }
        close(false);
    });

    document.addEventListener('keydown', function (e) {
        var toggle = e.target.closest && e.target.closest('[data-row-actions-toggle]');
        if (toggle && !open && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            show(toggle.closest('[data-row-actions]'), e.key === 'ArrowUp');
            return;
        }
        if (!open) { return; }
        if (e.key === 'Escape') { e.preventDefault(); close(true); return; }
        if (e.key === 'Tab') { close(true); e.preventDefault(); return; }
        if (!open.menu.contains(document.activeElement)) { return; }
        var list = items(), i = list.indexOf(document.activeElement), next = null;
        if (e.key === 'ArrowDown') { next = list[(i + 1) % list.length]; }
        else if (e.key === 'ArrowUp') { next = list[(i - 1 + list.length) % list.length]; }
        else if (e.key === 'Home') { next = list[0]; }
        else if (e.key === 'End') { next = list[list.length - 1]; }
        if (next) { e.preventDefault(); next.focus(); }
    });

    window.addEventListener('scroll', function (e) {
        if (open && !open.menu.contains(e.target)) { close(false); }
    }, true);
    window.addEventListener('resize', function () { close(false); });
    // A modal opened from the menu (edit forms, the shared confirm dialog) takes over: put the menu away.
    // The confirm dialog stops the click before it reaches the handler above, so this is what closes it then.
    if (window.jQuery) { window.jQuery(document).on('show.bs.modal', function () { close(false); }); }
})();
</script>
