<?php

namespace App\Models;

use App\Enums\DonationStatus;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Money only: nothing here may depend on votes (project plan, section 5.4).
 * No field is fillable, because amounts and statuses must never come from form data.
 */
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory, HasUlids;

    protected $attributes = [
        'status' => DonationStatus::Created->value,
        'currency' => 'USD',
        'refunded_cents' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => DonationStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['reference'];
    }

    public function newUniqueId(): string
    {
        return (string) Str::ulid();
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<Campaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /** @return BelongsTo<Participant, $this> */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    /** Only money PayPal has confirmed. */
    #[Scope]
    protected function counted(Builder $query): void
    {
        $query->whereIn('status', DonationStatus::counted());
    }

    /**
     * Confirmed money minus refunds, in cents:
     * Donation::totalCents(), or Donation::totalCents($dancer->donations()).
     */
    public static function totalCents(mixed $donations = null): int
    {
        return (int) ($donations ?? static::query())
            ->counted()
            ->selectRaw('COALESCE(SUM(amount_cents - refunded_cents), 0) AS total')
            ->value('total');
    }
}
