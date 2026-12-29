<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Archetype;

class Deck extends Model
{
    public const STATUS_PRIVATE = 'private';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'archetype_id',
        'name',
        'slug',
        'description',
        'difficulty',
        'is_active',
        'approval_status',
        'submitted_at',
        'reviewed_at',
        
        'author',
        'source',
        'tournament_name',
        'placement',
        'event_date',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Deck $deck) {
            if (! $deck->approval_status) {
                $deck->approval_status = $deck->user_id === null
                    ? self::STATUS_APPROVED
                    : self::STATUS_PRIVATE;
            }
        });

        static::updated(function (Deck $deck) {
            if ($deck->wasChanged(['approval_status', 'is_active']) && ! $deck->isPubliclyVisible()) {
                $deck->bookmarks()->delete();
            }
        });
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('approval_status', self::STATUS_APPROVED)
            ->where('is_active', true);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->approval_status === self::STATUS_APPROVED && (bool) $this->is_active;
    }

    public function canBeViewedBy(?User $user): bool
    {
        if ($this->isPubliclyVisible()) {
            return true;
        }

        if (! $user) {
            return false;
        }

        return $this->user_id === $user->id || $user->hasRole('super_admin');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->approval_status) {
            self::STATUS_PENDING => 'Pending Approval',
            self::STATUS_APPROVED => 'Published',
            self::STATUS_REJECTED => 'Rejected',
            default => 'Private',
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'deck_cards')
            ->withPivot([
                'quantity',
                'card_role',
            ])
            ->withTimestamps();
    }

    public function archetype()
    {
        return $this->belongsTo(
            Archetype::class
        );
    }

    public function tierListItems(): HasMany
    {
        return $this->hasMany(TierListItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getTotalGenesysPointsAttribute(): int
    {
        return $this->cards
            ->filter(function ($card) {
                return in_array(
                    $card->pivot->card_role,
                    ['main', 'extra', 'side']
                );
            })
            ->sum(function ($card) {
                return $card->genesys_points * $card->pivot->quantity;
            });
    }

    public function bookmarks()
    {
        return $this->hasMany(
            Bookmark::class
        );
    }
}