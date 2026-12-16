<x-layouts.admin :title="__('Hello, :name', ['name' => auth()->user()->name])">
    @if ($nextWaiting)
        <section class="mb-6 rounded-card bg-wait-pale p-5">
            <p class="mb-4 flex items-start gap-3 text-[1.25rem] font-bold text-wait"><x-icon name="clock" class="mt-0.5" />{{ trans_choice('{1} 1 dancer is waiting for you|[2,*] :count dancers are waiting for you', $waiting) }}</p>
            <x-button :href="route('admin.dancers.show', $nextWaiting)">{{ __('Check now') }}</x-button>
        </section>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-box :number="'$'.number_format(intdiv($raisedCents, 100))" :label="__('raised')" />
        <x-stat-box :number="number_format($donations)" :label="trans_choice('donation|donations', $donations)" />
        <x-stat-box :number="number_format($dancers)" :label="trans_choice('dancer on the site|dancers on the site', $dancers)" />
    </div>

    <x-button :kind="$nextWaiting ? 'second' : 'main'" :href="route('admin.dancers.create')" class="mt-6"><x-icon name="plus" />{{ __('Add a dancer') }}</x-button>
</x-layouts.admin>
