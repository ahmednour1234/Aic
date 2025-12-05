<?php
namespace App\Models;
use App\Traits\HasAuthor;
use App\Traits\HasClient;
use Awcodes\Curator\Models\Media;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
class Client extends Model implements Auditable
{
    use HasFactory, SoftDeletes, AuditableTrait, HasAuthor, HasClient;
    protected $fillable = [
        'name',
        'logo',
        'has_recommendation',
        'auto_lock_after',
        'notes',
        'status',
        'created_by',
    ];
    protected $casts = [
        'has_recommendation' => 'boolean',
        'auto_lock_after' => 'integer',
        'status' => 'string',
    ];
    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo');
    }
    public function branches()
    {
        return $this->hasMany(\App\Models\Branch\Branch::class);
    }
    public function managers()
    {
        return $this->hasMany(\App\Models\Manager\Manager::class);
    }
    public function analyses()
    {
        return $this->hasMany(\App\Models\Analysis::class);
    }
    public function visits()
    {
        return $this->hasMany(\App\Models\Visit::class);
    }
}
