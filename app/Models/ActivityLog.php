<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Who did what, and when. Rows are only ever added. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** What happened, in plain words, such as "approved Maya Haddad (No. 12)". */
    public function sentence(): string
    {
        $name = $this->details['name'] ?? '';
        $dancer = __(':name (No. :number)', ['name' => $name, 'number' => $this->details['number'] ?? '?']);

        return match ($this->action) {
            'dancer.added' => __('added :dancer', ['dancer' => $dancer]),
            'dancer.edited' => __('changed the details of :dancer', ['dancer' => $dancer]),
            'dancer.approved' => __('approved :dancer', ['dancer' => $dancer]),
            'dancer.declined' => __('declined :dancer', ['dancer' => $dancer]),
            'dancer.hidden' => __('hid :dancer', ['dancer' => $dancer]),
            'dancer.shown' => __('showed :dancer again', ['dancer' => $dancer]),
            'staff.invited' => __('invited :name to help', ['name' => $name]),
            'staff.link_sent' => __('sent a new link to :name', ['name' => $name]),
            'staff.password_set' => __('set a new password'),
            'staff.login' => __('logged in'),
            'donations.exported' => __('downloaded a donation report'),
            'staff.off' => __('turned off the login of :name', ['name' => $name]),
            'staff.on' => __('turned on the login of :name', ['name' => $name]),
            'settings.changed' => __('changed the settings: :list', ['list' => implode(', ', $this->details['changed'] ?? [])]),
            'settings.donations_open.on' => __('opened donations'),
            'settings.donations_open.off' => __('closed donations'),
            'settings.registration_open.on' => __('opened sign-up for dancers'),
            'settings.registration_open.off' => __('closed sign-up for dancers'),
            'settings.voting_enabled.on' => __('turned on votes'),
            'settings.voting_enabled.off' => __('turned off votes'),
            'settings.details_final.on' => __('said the event details are final'),
            'settings.details_final.off' => __('said the event details are not final'),
            default => $this->action,
        };
    }

    /** @param array<string, mixed> $details */
    public static function record(string $action, ?User $user = null, ?Model $subject = null, array $details = []): self
    {
        $log = new self;
        $log->action = $action;
        $log->user()->associate($user);
        $log->subject()->associate($subject);
        $log->details = $details ?: null;
        $log->save();

        return $log;
    }
}
