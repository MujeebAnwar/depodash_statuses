<span class="state-icon state-{{ $state }}" aria-hidden="true">
    @if ($state === 'operational')
        <svg viewBox="0 0 24 24" width="28" height="28"><path fill="currentColor" d="M9.2 16.2 4.8 11.8 3.4 13.2 9.2 19 20.6 7.6 19.2 6.2z"/></svg>
    @elseif ($state === 'major')
        <svg viewBox="0 0 24 24" width="28" height="28"><path fill="currentColor" d="M11 7h2v7h-2zm0 8h2v2h-2z"/></svg>
    @elseif ($state === 'maintenance')
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
            <circle cx="12" cy="12" r="8"/>
            <path d="M12 8v5l3 2"/>
        </svg>
    @else
        <svg viewBox="0 0 24 24" width="28" height="28"><path fill="currentColor" d="M11 6h2v8h-2zm0 10h2v2h-2z"/></svg>
    @endif
</span>
