<?php
namespace App\Models\Translation;
use App\Filament\Helpers\Translatable;
use App\Helpers\HasAuthor;
use App\Helpers\HasTranslations;
use App\Models\User;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Models\Audit;
class Translation extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, HasAuthor, Auditable, HasTranslations, Translatable;
    public $translationModel = TranslationLang::class;
    public array $translatedAttributes = [
        'content'
    ];
    protected $guarded = [
        'id', 'created_at', 'updated_at'
    ];
    public function category(): BelongsTo
    {
        return $this->belongsTo(TranslationCategory::class, 'translation_category_id', 'id');
    }
}
