@php
    use App\Enums\ParticipantStatus as Status;
    $name = $dancer->display_name;
    $waiting = $dancer->status === Status::Waiting;
@endphp
<x-layouts.admin :title="$waiting ? __('Check this dancer') : $name">
    @error('reason')
        <x-message tone="bad" class="mb-6">{{ $message }}</x-message>
    @enderror

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,480px)_1fr]">
        <section aria-label="{{ __('What people see') }}" class="overflow-hidden rounded-card bg-white shadow-card">
            <x-dancer-photo :dancer="$dancer" size="large" />
            <div class="p-5">
                <p class="text-text-soft">{{ __('No. :number', ['number' => $dancer->number]) }}@if ($dancer->isTeam()) · {{ __('Team') }}@endif</p>
                <p class="text-[1.5rem] leading-tight font-bold">{{ $name }}</p>
                @if ($dancer->bio)
                    <p class="mt-3 whitespace-pre-line">{{ $dancer->bio }}</p>
                @endif
            </div>
        </section>

        <div class="grid gap-6">
            <div class="grid gap-3">
                @if (in_array($dancer->status, [Status::Waiting, Status::Declined, Status::Hidden], true))
                    <form method="POST" action="{{ route('admin.dancers.approve', $dancer) }}">
                        @csrf
                        <x-button class="sm:w-full">{{ $dancer->status === Status::Hidden ? __('Show on the site again') : __('Approve') }}</x-button>
                    </form>
                @endif
                @if ($waiting)
                    <x-confirm-box :action="route('admin.dancers.decline', $dancer)" :question="__('Decline :name?', ['name' => $name])" :detail="__('This dancer will not be on the site.')" :yes="__('Yes, decline')" :open="__('Decline')" class="sm:w-full">
                        <x-field name="reason" :label="__('Why?')" :help="__('Only staff can see this.')" maxlength="200" autocomplete="off" optional />
                    </x-confirm-box>
                @endif
                <x-button kind="second" class="sm:w-full" :href="route('admin.dancers.edit', $dancer)"><x-icon name="pencil" />{{ __('Change details') }}</x-button>
                @if ($dancer->status === Status::Approved)
                    <x-button kind="second" class="sm:w-full" :href="$dancer->publicUrl()" target="_blank">{{ __('See the public page') }}</x-button>
                    <x-confirm-box :action="route('admin.dancers.hide', $dancer)" :question="__('Hide :name?', ['name' => $name])" :detail="__('People will not see this dancer. You can show the dancer again later.')" :yes="__('Yes, hide')" :open="__('Hide')" class="sm:w-full" />
                @endif
            </div>

            <section class="rounded-card bg-white p-5 shadow-card">
                <h2 class="mb-4">{{ __('Only staff can see this') }}</h2>
                <dl class="grid gap-4">
                    <div>
                        <dt class="text-base text-text-soft">{{ __('Now') }}</dt>
                        <dd class="mt-1"><x-status-label :tone="$dancer->status->tone()">{{ __($dancer->status->label()) }}</x-status-label></dd>
                    </div>
                    @if ($dancer->captain_name)
                        <div><dt class="text-base text-text-soft">{{ __('Captain') }}</dt><dd>{{ $dancer->captain_name }}</dd></div>
                    @endif
                    <div><dt class="text-base text-text-soft">{{ __('Email') }}</dt><dd class="break-all">{{ $dancer->email }}</dd></div>
                    <div>
                        <dt class="text-base text-text-soft">{{ __('Under 18?') }}</dt>
                        <dd>{{ $dancer->is_minor ? __('Yes. Parent or guardian: :name', ['name' => $dancer->guardian_name]) : __('No') }}</dd>
                    </div>
                    <div><dt class="text-base text-text-soft">{{ __('Added') }}</dt><dd><x-when :time="$dancer->created_at" /></dd></div>
                    @if ($dancer->reviewer)
                        <div><dt class="text-base text-text-soft">{{ __('Last decision') }}</dt><dd>{{ $dancer->reviewer->name }}, <x-when :time="$dancer->reviewed_at" /></dd></div>
                    @endif
                    @if ($dancer->decline_reason)
                        <div><dt class="text-base text-text-soft">{{ __('Why it was declined') }}</dt><dd>{{ $dancer->decline_reason }}</dd></div>
                    @endif
                </dl>
            </section>
        </div>
    </div>

    <a href="{{ route('admin.dancers.index') }}" class="link mt-6 inline-flex min-h-12 items-center">{{ __('See all dancers') }}</a>
</x-layouts.admin>
