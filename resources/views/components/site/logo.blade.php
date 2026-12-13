{{--
    compact (the header): on phones the brush mark stands alone and the name
    joins it from tablet width up. It stays a size smaller until very wide
    screens, so it fits between the menus on a laptop.
--}}
@props(['compact' => false])

@php
    // Full class names, so Tailwind finds them.
    $large = $compact
        ? ['row' => '2xl:gap-3.5', 'mark' => '2xl:h-12', 'name' => '2xl:text-[1.8rem]', 'tagline' => '2xl:text-[10px] 2xl:rtl:text-[12px]']
        : ['row' => 'lg:gap-3.5', 'mark' => 'lg:h-12', 'name' => 'lg:text-[1.8rem]', 'tagline' => 'lg:text-[10px] lg:rtl:text-[12px]'];
@endphp

<span {{ $attributes->class(['flex items-center gap-3 leading-none', $large['row']]) }}>
    <span @class(['brand-mark h-10', $large['mark']]) aria-hidden="true"></span>
    <span @class(['flex-col items-center', 'hidden sm:flex' => $compact, 'flex' => ! $compact])>
        {{-- The wordmark keeps its Latin brand font and direction in every language. --}}
        <span dir="ltr" @class(["font-['Taviraj',serif] text-[1.55rem] tracking-[0.22em]", $large['name']])>CHAREH<span class="opacity-60">ARCH</span></span>
        <span @class(['mt-1.5 text-[9px] font-normal tracking-[0.32em] uppercase opacity-80 rtl:mt-2 rtl:text-[11px] rtl:tracking-normal', $large['tagline']])>{{ __('Architecture & Competitions') }}</span>
    </span>
</span>
