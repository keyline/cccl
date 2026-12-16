@php
    use App\Enums\ParticipantType;
    $type = old('type', $dancer->type?->value ?? '');
    $isMinor = old('is_minor', $dancer->exists ? (string) (int) $dancer->is_minor : '');
@endphp
<div x-data="{ type: @js($type), minor: @js($isMinor) }" class="grid gap-6">
    <x-choices name="type" :label="__('Who is dancing?')" :value="$type" x-model="type"
        :options="[ParticipantType::Individual->value => __('One person'), ParticipantType::Team->value => __('A team')]" />

    <x-field name="display_name" :label="__('Name')" :help="__('People will see this name. For a team, type the team name.')" :value="$dancer->display_name" maxlength="60" autocomplete="off" />

    <div x-show="type === 'team'">
        <x-field name="captain_name" :label="__('Captain’s name')" :value="$dancer->captain_name" maxlength="60" autocomplete="off" x-bind:disabled="type !== 'team'" />
    </div>

    <x-field name="email" type="email" :label="__('Email')" :help="__('Only staff can see this.')" :value="$dancer->email" autocomplete="off" />

    <x-textarea name="bio" :label="__('About the dancer')" :help="__('For a team, type the names of the team members. Use 300 letters or fewer.')" :value="$dancer->bio" maxlength="300" optional />

    <x-photo-field :label="__('Photo')" :help="__('You can add it later. Until then, people see the first letter of the name.')" :current="$dancer->photoUrl('large')" optional />

    <x-choices name="is_minor" :label="__('Is any dancer under 18?')" :value="$isMinor" x-model="minor" :options="['0' => __('No'), '1' => __('Yes')]" />

    <div x-show="minor === '1'">
        <x-field name="guardian_name" :label="__('Name of the parent or guardian')" :help="__('Only staff can see this.')" :value="$dancer->guardian_name" maxlength="60" autocomplete="off" x-bind:disabled="minor !== '1'" />
    </div>

    @unless ($dancer->exists)
        <x-check name="consent" :label="__('The dancer said yes to showing this name, photo and story on the website. If a dancer is under 18, the parent or guardian said yes.')" />
    @endunless
</div>
