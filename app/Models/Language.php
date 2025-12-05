<?php
namespace App\Models;
use App\Helpers\HasAuthor;
use App\Helpers\HasMedia;
use App\Helpers\HasStatus;
use Awcodes\Curator\Models\Media;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;
class Language extends Model implements Auditable
{
    use HasFactory, HasAuthor, HasMedia, HasStatus, \OwenIt\Auditing\Auditable;
    public array $upload_attributes = [
        'image_id'
    ];
    protected $guarded = ['id', 'created_at', 'updated_at'];
}
