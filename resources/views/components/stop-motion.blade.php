<button type="button" x-cloak x-data="motionButton" x-on:click="toggle()" {{ $attributes->class('inline-flex min-h-12 items-center gap-2 font-bold underline underline-offset-4 motion-reduce:hidden') }}>
    <x-icon name="circle-pause" x-show="! still" /><x-icon name="circle-play" x-show="still" />
    <span x-text="still ? @js(__('Start motion')) : @js(__('Stop motion'))"></span>
</button>
