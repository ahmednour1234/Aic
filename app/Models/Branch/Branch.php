<?php
namespace App\Models\Branch;
use App\Models\Admin;
use App\Models\Client;
use App\Traits\HasAuthor;
use App\Traits\HasBranch;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
class Branch extends Model implements Auditable, TranslatableContract
{
    use HasFactory, SoftDeletes, Translatable, AuditableTrait, HasAuthor, HasBranch;
    public array $translatedAttributes = ['name', 'description', 'notes'];
    protected $fillable = [
        'client_id',
        'map_link',
        'longitude',
        'latitude',
        'status',
        'created_by',
    ];
    protected $casts = [
        'longitude' => 'decimal:8',
        'latitude' => 'decimal:8',
        'status' => 'string',
    ];
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
