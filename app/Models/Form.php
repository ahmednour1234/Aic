<?php
namespace App\Models;
use App\Traits\HasForm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Form extends Model
{
    use HasFactory, HasForm;
    protected $fillable = [
        'title',
        'description',
        'languages',
        'has_pass_fail',
        'show_scores_in_client_view',
        'show_section_field_scores_in_client_view',
        'show_all_fields_in_submission',
        'is_active',
        'created_by',
    ];
    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'languages' => 'array',
        'has_pass_fail' => 'boolean',
        'show_scores_in_client_view' => 'boolean',
        'show_section_field_scores_in_client_view' => 'boolean',
        'show_all_fields_in_submission' => 'boolean',
        'is_active' => 'boolean',
    ];
    public function sections(): HasMany
    {
        return $this->hasMany(FormSection::class)->orderBy('order');
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin::class, 'created_by');
    }
    public function admins()
    {
        return $this->belongsToMany(\App\Models\Admin::class, 'admin_form')
            ->withTimestamps();
    }
    public function getLocalizedTitle(): string
    {
        $titles = is_array($this->title) ? $this->title : (is_string($this->title) ? json_decode($this->title, true) : []);
        return $titles[app()->getLocale()] ?? $titles['en'] ?? 'Untitled Form';
    }
    public function getLocalizedDescription(): string
    {
        $descriptions = is_array($this->description) ? $this->description : (is_string($this->description) ? json_decode($this->description, true) : []);
        return $descriptions[app()->getLocale()] ?? $descriptions['en'] ?? '';
    }
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
    
    public function loadFullStructure()
    {
        return $this->load(['sections' => function($query) {
            $query->with(['fields', 'subsections.fields']);
        }]);
    }
}
