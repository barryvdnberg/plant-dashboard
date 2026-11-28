<?php

namespace App\Models;

use App\Models\Concerns\HasModelLabel;
use App\Models\Contracts\CachesLocalizedLabels;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

class Localizable extends MorphPivot
{
    use HasModelLabel;

    protected $table = 'localizables';

    public $incrementing = true;

    protected static function booted(): void
    {
        $invalidateLabels = function (Localizable $localization): void {
            foreach ([$localization->getAttributes(), $localization->getRawOriginal()] as $attributes) {
                $type = $attributes['localizable_type'] ?? null;
                $class = $type ? (Relation::getMorphedModel($type) ?? $type) : null;

                if ($class && is_a($class, CachesLocalizedLabels::class, true)) {
                    $class::forgetLocalizedLabels((int) $attributes['language_id']);
                }
            }
        };

        static::saved($invalidateLabels);
        static::deleted($invalidateLabels);
    }

    protected $fillable = [
        'language_id',
        'value',
        'synonyms',
        'field',
        'sort',
    ];

    public function localizable(): MorphTo
    {
        return $this->morphTo();
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }
}
