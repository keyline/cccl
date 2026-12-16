{{-- Local computers only: every shared part on one page, to check the design. --}}
<x-layouts.base title="Design parts" private class="bg-page">
    <main class="mx-auto grid max-w-[1120px] gap-10 px-4 py-8">
        <h1>Design parts</h1>

        <section class="grid gap-4">
            <h2>Colors</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach (['bg-navy text-white' => 'Navy', 'bg-teal' => 'Teal', 'bg-yellow' => 'Yellow', 'bg-orange' => 'Orange', 'bg-lime' => 'Light green', 'bg-green' => 'Green', 'bg-teal-dark text-white' => 'Dark teal', 'bg-teal-pale' => 'Pale teal'] as $look => $word)
                    <div class="{{ $look }} flex h-20 items-end rounded-card p-3 font-bold">{{ $word }}</div>
                @endforeach
            </div>
        </section>

        <section class="grid gap-4">
            <h2>Buttons</h2>
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <x-button type="button" kind="donate">Donate $50</x-button>
                <x-button type="button">Save</x-button>
                <x-button type="button" kind="second">Back</x-button>
                <x-confirm-box action="/design" question="Hide Maya Haddad?" detail="People will not see this page." yes="Yes, hide" open="Hide" />
            </div>
        </section>

        <section class="grid max-w-[560px] gap-4">
            <h2>Form fields</h2>
            <x-field name="name" label="Name" help="The name people will see." />
            <x-field name="nickname" label="Nickname" optional />
            <x-field name="secret" type="password" label="Password" autocomplete="off" />
        </section>

        <section class="grid gap-4">
            <h2>Messages and labels</h2>
            <x-message tone="good">Saved. Maya Haddad is now on the site.</x-message>
            <x-message tone="wait">We are waiting for PayPal. You do not need to pay again.</x-message>
            <x-message tone="bad">That photo is too big. Please choose one under 10 MB.</x-message>
            <div class="flex flex-wrap gap-3">
                @foreach (App\Enums\ParticipantStatus::cases() as $status)
                    <x-status-label :tone="$status->tone()">{{ $status->label() }}</x-status-label>
                @endforeach
            </div>
        </section>

        <section class="grid gap-4">
            <h2>Boxes</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat-box number="$12,450" label="raised" />
                <x-stat-box number="186" label="donations" />
                <x-stat-box number="24" label="dancers" />
            </div>
            <x-empty-list title="No dancers yet">Add your first dancer.</x-empty-list>
        </section>
    </main>
</x-layouts.base>
