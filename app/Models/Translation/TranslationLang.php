<?php
namespace App\Models\Translation;
use App\Models\Faq\Faq;
use App\Models\Seo\SeoLang;
use App\Models\User;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Models\Audit;
class TranslationLang extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;
    public $timestamps = false;
    protected $table = "translations_lang";
    protected $guarded = [
        'id'
    ];
}
