<?php

namespace App\Models;

use App\Enums\ParticipantSource;
use App\Enums\ParticipantStatus;
use App\Enums\ParticipantType;
use Database\Factories\ParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * One dancer or one team. People see the word "dancer" on every screen.
 */
#[Fillable([
    'type', 'display_name', 'captain_name', 'email', 'bio',
    'is_minor', 'guardian_name',
])]
class Participant extends Model
{
    /** @use HasFactory<ParticipantFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'status' => ParticipantStatus::Waiting->value,
    ];

    protected function casts(): array
    {
        return [
            'type' => ParticipantType::class,
            'status' => ParticipantStatus::class,
            'source' => ParticipantSource::class,
            'is_minor' => 'boolean',
            'consent_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return HasMany<Donation, $this> */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** The last part of the public address, such as "12-maya-haddad". */
    public function address(): string
    {
        return rtrim($this->number.'-'.Str::slug($this->display_name), '-');
    }

    public function publicUrl(): string
    {
        return route('dancers.show', $this->address());
    }

    /** Who to say hello to in an email. */
    public function contactName(): string
    {
        return $this->captain_name ?? $this->guardian_name ?? $this->display_name;
    }

    public function isTeam(): bool
    {
        return $this->type === ParticipantType::Team;
    }

    /** "small" for cards and lists, "large" for the dancer's own page. */
    public function photoUrl(string $size = 'small'): ?string
    {
        return $this->photo_path && in_array($size, ['small', 'large'], true)
            ? route('dancers.photo', [$this->id, $size]) : null;
    }

    /**
     * Find by dancer number, name, captain or email.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $words): void
    {
        $words = trim($words);
        $like = '%'.addcslashes($words, '%_\\').'%';

        $query->where(function (Builder $query) use ($words, $like) {
            $query->whereLike('display_name', $like)
                ->orWhereLike('captain_name', $like)
                ->orWhereLike('email', $like);

            if (ctype_digit(ltrim($words, '#'))) {
                $query->orWhere('number', (int) ltrim($words, '#'));
            }
        });
    }

    /** Only dancers the public may see. */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('status', ParticipantStatus::Approved);
    }
}
