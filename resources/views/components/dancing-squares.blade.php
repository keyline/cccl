@props(['set' => 'hero'])
{{-- Soft squares in the logo colors that drift like dancers. Never the real logo. Keep them at the edges. --}}
@php
    // [left, top, size, color, seconds, move x, move y, turn]
    $squares = match ($set) {
        'hero' => [
            ['-3%', '6%', '88px', 'teal', 24, '34px', '30px', 0],
            ['7%', '14%', '60px', 'orange', 31, '-26px', '34px', 8],
            ['88%', '4%', '104px', 'lime', 28, '-32px', '26px', 0],
            ['80%', '13%', '56px', 'yellow', 22, '28px', '-24px', -10],
            ['-5%', '78%', '110px', 'yellow', 33, '30px', '-34px', 0],
            ['9%', '90%', '64px', 'green', 26, '-22px', '-28px', 12],
            ['90%', '82%', '96px', 'orange', 29, '-34px', '-26px', 0],
            ['82%', '92%', '58px', 'teal', 35, '24px', '-32px', -6],
        ],
        // Around the photo on phones, where the words fill the full width.
        'photo' => [
            ['-7%', '-2%', '76px', 'teal', 24, '12px', '22px', 0],
            ['8%', '-5%', '46px', 'orange', 31, '-12px', '16px', 8],
            ['84%', '-1%', '82px', 'lime', 28, '-14px', '20px', 0],
            ['78%', '-6%', '42px', 'yellow', 22, '14px', '10px', -10],
            ['-10%', '78%', '90px', 'yellow', 33, '14px', '-24px', 0],
            ['86%', '84%', '84px', 'orange', 29, '-12px', '-22px', 0],
        ],
        'band' => [
            ['-4%', '-10%', '92px', 'orange', 30, '28px', '24px', 0],
            ['92%', '-6%', '84px', 'teal', 26, '-26px', '28px', 0],
            ['94%', '84%', '100px', 'yellow', 34, '-30px', '-26px', 0],
            ['-3%', '86%', '72px', 'lime', 28, '24px', '-22px', 8],
        ],
    };
@endphp
<div aria-hidden="true" {{ $attributes->class(['dancing-squares', 'overflow-visible!' => $set === 'photo']) }}>
    @foreach ($squares as [$x, $y, $size, $color, $time, $dx, $dy, $turn])
        <span style="--x:{{ $x }};--y:{{ $y }};--size:{{ $size }};--color:var(--color-{{ $color }});--time:{{ $time }}s;--dx:{{ $dx }};--dy:{{ $dy }};--turn:{{ $turn }}deg;animation-delay:-{{ $time / 3 }}s"></span>
    @endforeach
</div>
