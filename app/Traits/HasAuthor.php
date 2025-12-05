<?php
namespace App\Traits;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
trait HasAuthor
{
    protected static function bootHasAuthor(): void
    {
        static::creating(function ($model) {
            if (auth('admin')->check() && !$model->created_by) {
                $model->created_by = auth('admin')->id();
            }
        });
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
