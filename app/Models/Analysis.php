<?php
namespace App\Models;
use App\Traits\HasBranch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Awcodes\Curator\Models\Media;
class Analysis extends Model
{
    use HasFactory, SoftDeletes, HasBranch;
    protected $fillable = [
        'client_id',
        'branch_id',
        'date_of_submission',
        'type_of_analysis',
        'type_of_sample',
        'no_of_samples',
        'lab_name',
        'attachment',
        'status',
        'created_by',
    ];
    protected $casts = [
        'date_of_submission' => 'date',
    ];
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Branch\Branch::class);
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
    public function attachmentFile(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'attachment');
    }
}
