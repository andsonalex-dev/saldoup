@props(['name' => 'list'])
<svg {{ $attributes->class(['finance-icon']) }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name)
@case('plus')<path d="M12 5v14M5 12h14"/>@break
@case('bank')<path d="m3 9 9-6 9 6H3Zm2 3v6m7-6v6m7-6v6M3 21h18"/>@break
@case('down')<path d="M12 3v18m-7-7 7 7 7-7"/>@break
@case('up')<path d="M12 21V3m-7 7 7-7 7 7"/>@break
@case('transfer')<path d="M3 7h17m-5-5 5 5-5 5M21 17H4m5-5-5 5 5 5"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('tag')<path d="M3 3h8l10 10-8 8L3 11V3Z"/><circle cx="7.5" cy="7.5" r="1"/>@break
@case('settings')<circle cx="12" cy="12" r="4"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>@break
@default<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
@endswitch
</svg>
