@props(['time'])
<time datetime="{{ $time->toIso8601String() }}" {{ $attributes }}>{{ $time->timezone(config('app.display_timezone'))->format('F j, Y, g:i a') }}</time>
