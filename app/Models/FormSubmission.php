<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class FormSubmission extends Model
{
    use HasFactory;
    protected $fillable = [
        'visit_id',
        'form_id',
        'submission_data',
        'total_score',
        'pass_fail_status',
        'total_deductions',
        'na_field_count',
        'submitted_by',
        'submitted_at',
        'manually_locked',
    ];
    protected $casts = [
        'submission_data' => 'array',
        'total_score' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'submitted_at' => 'datetime',
        'manually_locked' => 'boolean',
    ];
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin::class, 'submitted_by');
    }
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }
}
