{{-- A stepped edge of squares between two colors. The color is the text color. --}}
@php($heights = [1, 2, 1, 3, 2, 1, 1, 2, 3, 2, 1, 2, 1, 1, 3, 1, 2, 2, 1, 3, 1, 2, 1, 2])
@php($id = 'edge-'.Str::random(6))
<svg aria-hidden="true" {{ $attributes->class('block h-24 w-full') }} width="100%" height="96">
    <defs>
        <pattern id="{{ $id }}" width="{{ count($heights) * 32 }}" height="96" patternUnits="userSpaceOnUse" fill="currentColor">
            @foreach ($heights as $i => $tall)
                <rect x="{{ $i * 32 }}" y="{{ 96 - $tall * 32 + 0 }}" width="32.5" height="{{ $tall * 32 + 1 }}" />
            @endforeach
            @foreach ([[96, 0, 'teal'], [256, 0, 'orange'], [448, 0, 'lime'], [608, 0, 'yellow'], [32, 32, 'yellow'], [512, 32, 'teal'], [672, 32, 'orange']] as [$x, $y, $color])
                <rect x="{{ $x }}" y="{{ $y }}" width="32" height="32" fill="var(--color-{{ $color }})" />
            @endforeach
        </pattern>
    </defs>
    <rect width="100%" height="96" fill="url(#{{ $id }})" />
</svg>
