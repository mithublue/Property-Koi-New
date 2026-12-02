@props(['code', 'class' => 'w-6 h-4'])

{{-- Inline SVG flags: Windows does not render flag emoji (shows "TR"). --}}
@switch(strtoupper($code))
    @case('TR')
        <svg {{ $attributes->merge(['class' => $class . ' inline-block rounded-[3px] shadow-xs shrink-0']) }} viewBox="0 0 30 20" role="img" aria-label="Turkey">
            <rect width="30" height="20" fill="#E30A17"/>
            <circle cx="11" cy="10" r="5" fill="#fff"/>
            <circle cx="12.3" cy="10" r="4" fill="#E30A17"/>
            <polygon fill="#fff" points="14.90,10.00 16.43,9.44 16.49,7.81 17.49,9.10 19.06,8.65 18.15,10.00 19.06,11.35 17.49,10.90 16.49,12.19 16.43,10.56"/>
        </svg>
        @break
    @case('MY')
        <svg {{ $attributes->merge(['class' => $class . ' inline-block rounded-[3px] shadow-xs shrink-0']) }} viewBox="0 0 28 20" role="img" aria-label="Malaysia">
            @for($stripe = 0; $stripe < 14; $stripe++)
                <rect y="{{ $stripe * (20 / 14) }}" width="28" height="{{ 20 / 14 }}" fill="{{ $stripe % 2 === 0 ? '#CC0001' : '#fff' }}"/>
            @endfor
            <rect width="14" height="{{ 20 / 14 * 8 }}" fill="#010066"/>
            <circle cx="5" cy="5.7" r="3.4" fill="#FFCC00"/>
            <circle cx="6.1" cy="5.7" r="2.9" fill="#010066"/>
            <polygon fill="#FFCC00" points="10.00,3.30 10.53,4.77 12.09,4.82 10.86,5.78 11.29,7.28 10.00,6.40 8.71,7.28 9.14,5.78 7.91,4.82 9.47,4.77"/>
        </svg>
        @break
    @case('BD')
        <svg {{ $attributes->merge(['class' => $class . ' inline-block rounded-[3px] shadow-xs shrink-0']) }} viewBox="0 0 30 20" role="img" aria-label="Bangladesh">
            <rect width="30" height="20" fill="#006A4E"/>
            <circle cx="13.5" cy="10" r="6" fill="#F42A41"/>
        </svg>
        @break
    @default
        <span {{ $attributes }} aria-hidden="true">🌐</span>
@endswitch
