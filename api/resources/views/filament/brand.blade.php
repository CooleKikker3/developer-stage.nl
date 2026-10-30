{{-- Logo van het beheerpaneel en het bedrijfsportaal: hetzelfde als op de kaart (</> en ".nl" in limoen) --}}
<span style="display: inline-flex; align-items: center; gap: 0.6rem; font-weight: 800; font-size: 1.15rem; letter-spacing: -0.01em; white-space: nowrap;">
    <svg viewBox="0 0 64 64" aria-hidden="true" style="width: 1.9rem; height: 1.9rem; flex-shrink: 0;">
        <rect width="64" height="64" rx="14" fill="#111111"/>
        <g fill="none" stroke="#c8f169" stroke-width="6" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="22,20 10,32 22,44"/>
            <polyline points="42,20 54,32 42,44"/>
            <line x1="36" y1="16" x2="28" y2="48"/>
        </g>
    </svg>
    <span>developer-stage<span class="ds-brand-tld">.nl</span></span>
    <span style="font-size: 0.72rem; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; color: var(--gray-500);">{{ $label }}</span>
</span>
{{-- Limoen is op donker goed leesbaar, op wit niet: in de lichte stand een donkerder groen --}}
<style>
    .ds-brand-tld { color: #4d7c0f; }
    .dark .ds-brand-tld { color: #c8f169; }
</style>
