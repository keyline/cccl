<?php

namespace App\Models;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'slug', 'title', 'tagline', 'story', 'event_date', 'preset_amounts_cents',
    'min_amount_cents', 'max_amount_cents', 'votes_per_dollar', 'voting_enabled',
    'registration_open', 'donations_open', 'legal_text', 'tax_text',
    'event_time', 'venue_name', 'venue_address', 'ticket_text', 'schedule',
    'contact_phone', 'contact_email', 'details_final',
])]
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'preset_amounts_cents' => 'array',
            'voting_enabled' => 'boolean',
            'registration_open' => 'boolean',
            'donations_open' => 'boolean',
            'details_final' => 'boolean',
        ];
    }

    /** The site runs one campaign for now. */
    public static function current(): self
    {
        return static::where('slug', 'miami-dance')->firstOrFail();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<Participant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class);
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

    /** Whole days until the event, in Miami time. 0 on the day, less than 0 after it. */
    public function daysToGo(): int
    {
        $zone = config('app.display_timezone');

        return (int) round(now($zone)->startOfDay()->diffInDays($this->event_date->copy()->shiftTimezone($zone)));
    }

    /**
     * The plan for the day. Staff type one line for each, such as "4:00 pm - Dancing starts".
     *
     * @return list<array{string, string}> time and what happens
     */
    public function scheduleLines(): array
    {
        $lines = array_filter(array_map(trim(...), preg_split('/\R/u', (string) $this->schedule)));

        return array_values(array_map(function (string $line) {
            $parts = preg_split('/\s+[-–—]\s+/u', $line, 2);

            return count($parts) === 2 ? $parts : ['', $line];
        }, $lines));
    }

    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => "{$this->venue_name}, {$this->venue_address}"]);
    }

    /**
     * Give out the next dancer number. The row is locked, so two people who
     * register at the same moment cannot get the same one.
     */
    public function takeNextNumber(): int
    {
        return DB::transaction(function () {
            $number = static::query()->lockForUpdate()->findOrFail($this->getKey())->next_number;

            static::query()->whereKey($this->getKey())->update(['next_number' => $number + 1]);
            $this->setAttribute('next_number', $number + 1)->syncOriginalAttribute('next_number');

            return $number;
        });
    }
}
