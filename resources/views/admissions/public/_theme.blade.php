{{-- Shared look for the public review and status pages (matches the application form). --}}
<style>
    .public-site-main { max-width: 68rem !important; padding-top: 1.5rem !important; }
    .adx { --g: #0b6b3a; --g-dark: #08542d; --g-soft: #e7f3ec; --ink: #0f172a; --muted: #475569; --line: #e2e8e5; --field: #cfd8d3;
        color: var(--ink); font-size: 15px; line-height: 1.5; }
    .adx *, .adx *::before, .adx *::after { box-sizing: border-box; }
    .adx h1, .adx h2, .adx h3 { color: var(--ink); }
    .adx-card { background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .adx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; padding: 0 18px; border: 1px solid var(--field); border-radius: 10px; background: #fff; color: var(--ink) !important; font: inherit; font-size: 15px; font-weight: 600; text-decoration: none !important; cursor: pointer; white-space: nowrap; }
    .adx-btn:hover { background: #f6f8f7; }
    .adx-btn--primary { border-color: var(--g); background: var(--g); color: #fff !important; }
    .adx-btn--primary:hover { background: var(--g-dark); }
    .adx-btn[disabled], .adx-btn[aria-disabled="true"] { opacity: .5; cursor: not-allowed; pointer-events: none; }
    .adx-btn--block { width: 100%; }
    .adx-btn--sm { min-height: 38px; padding: 0 14px; font-size: 14px; }
    .adx-tag { display: inline-flex; align-items: center; padding: 2px 10px; border-radius: 999px; font-size: 12.5px; font-weight: 600; white-space: nowrap; }
    .adx-tag--ok { background: var(--g-soft); color: var(--g); }
    .adx-tag--warn { background: #fef3c7; color: #92400e; }
    .adx-tag--muted { background: #eef2f0; color: var(--muted); }
    .adx-hint { font-size: 13.5px; color: var(--muted); }
    .adx-note { padding: 10px 12px; border-radius: 10px; background: #fef7e6; color: #78350f; font-size: 13.5px; }

    .adx-steps { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
    .adx-steps__done { color: var(--g); }
    .adx-steps__now { background: var(--g); color: #fff; padding: 4px 12px; border-radius: 999px; }
    .adx-steps__later { color: var(--muted); }
    .adx-steps__sep { color: #94a3b8; }
    .adx-bars, .adx-bars-label { display: none; }

    .adx-person { display: flex; align-items: center; gap: 16px; padding: 20px 24px; }
    .adx-photo { flex: 0 0 72px; width: 72px; height: 108px; border-radius: 12px; object-fit: cover; background: #eef2f0; display: inline-flex; align-items: center; justify-content: center; }
    .adx-sec { padding: 18px 24px; border-top: 1px solid #eef2f0; }
    .adx-sec__head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .adx-sec__head h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .adx-edit { display: inline-flex; align-items: center; min-height: 36px; padding: 0 12px; border-radius: 8px; font-size: 14px; font-weight: 600; color: var(--g) !important; text-decoration: none !important; }
    .adx-edit:hover { background: var(--g-soft); }
    .adx-dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px 24px; margin: 0; }
    .adx-dl dt { font-size: 13px; font-weight: 400; color: var(--muted); }
    .adx-dl dd { margin: 2px 0 0; font-weight: 600; word-break: break-word; }
    .adx-dl dd.is-empty { color: #64748b; font-weight: 400; }

    .adx-next { padding: 4px 24px 8px; }
    .adx-next__item { display: flex; gap: 14px; padding: 16px 0; border-bottom: 1px solid #eef2f0; }
    .adx-next__item:last-child { border-bottom: 0; }
    .adx-next__n { flex: 0 0 30px; width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; background: #eef2f0; color: var(--muted); }
    .adx-next__item.is-now .adx-next__n { background: var(--g); color: #fff; }
    .adx-next__item.is-done .adx-next__n { background: var(--g-soft); color: var(--g); }
    .adx-next__item h3 { margin: 0; font-size: 16px; font-weight: 700; }
    .adx-next__item p { margin: 2px 0 0; color: var(--muted); font-size: 14px; }

    @media (max-width: 767.98px) {
        .public-site-main { padding: .75rem .75rem 1.5rem !important; }
        .adx-steps { display: none; }
        .adx-bars { display: flex; gap: 4px; margin-bottom: 8px; }
        .adx-bars-label { display: block; }
        .adx-bars span { flex: 1; height: 5px; border-radius: 3px; background: #dfe6e2; }
        .adx-bars span.is-on { background: var(--g); }
        .adx-person { padding: 16px; }
        .adx-photo { flex-basis: 60px; width: 60px; height: 90px; }
        .adx-sec { padding: 14px 16px; }
        .adx-dl { grid-template-columns: 1fr; gap: 0; }
        .adx-dl > div { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; }
        .adx-dl dd { margin: 0; text-align: right; }
        .adx-next { padding: 4px 16px 8px; }
    }
    @media print {
        .public-site-header, .public-site-footer, .adx-noprint { display: none !important; }
        .public-site-main { max-width: none !important; padding: 0 !important; }
        .adx-card { border: 0; }
        .adx-sec { break-inside: avoid; }
    }
</style>
