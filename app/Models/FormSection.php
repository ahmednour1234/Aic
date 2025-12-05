<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class FormSection extends Model
{
    use HasFactory;
    protected $fillable = [
        'form_id',
        'parent_section_id',
        'title',
        'description',
        'weight',
        'deduction',
        'weight_manually_set',
        'display_as_individual',
        'order',
    ];
    protected $casts = [
        'title' => 'array',
        'description' => 'array',
        'weight' => 'decimal:2',
        'deduction' => 'decimal:2',
        'weight_manually_set' => 'boolean',
        'display_as_individual' => 'boolean',
    ];
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('order');
    }
    public function subsections(): HasMany
    {
        return $this->hasMany(FormSection::class, 'parent_section_id')->orderBy('order');
    }
    public function parentSection(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'parent_section_id');
    }
    public function getLocalizedTitle(): string
    {
        $titles = is_array($this->title) ? $this->title : (is_string($this->title) ? json_decode($this->title, true) : []);
        return $titles[app()->getLocale()] ?? $titles['en'] ?? 'Untitled Section';
    }
    public function getLocalizedDescription(): string
    {
        $descriptions = is_array($this->description) ? $this->description : (is_string($this->description) ? json_decode($this->description, true) : []);
        return $descriptions[app()->getLocale()] ?? $descriptions['en'] ?? '';
    }
    public function isSubsection(): bool
    {
        return $this->parent_section_id !== null;
    }
}
