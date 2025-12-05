<?php
namespace App\Models\Translation;
use App\Helpers\HasAuthor;
use App\Helpers\HasTranslations;
use App\Models\User;
use Arr;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Models\Audit;
class TranslationCategory extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable, HasAuthor, HasTranslations;
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];
    public static function getTranslations($locale, $group): array
    {
        $group = static::query()->where('title', $group)->first();
        if (!$group)
            return [];
        return Arr::undot(
            Translation::where('translation_category_id', $group->id)
                ->orderByDesc('updated_at')
                ->get()
                ->map(function (Translation $translation) use ($locale) {
                    return Arr::undot([
                        'key' => $translation->key,
                        'text' => $translation->translate($locale)?->content ?? $translation->key
                    ]);
                })
                ->pluck('text', 'key')
                ->toArray()
        );
    }
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class);
    }
}
