@props(['name'])
{{-- Always put a word beside an icon (design guide, rule 5). Icons: Lucide, ISC license. --}}
<span aria-hidden="true" {{ $attributes->class('inline-block size-6 shrink-0 [&>svg]:size-full') }}>{!! file_get_contents(resource_path("icons/{$name}.svg")) !!}</span>
