<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class FormField extends Model
{
    use HasFactory;
    protected $fillable = [
        'form_section_id',
        'label',
        'type',
        'helper_text',
        'is_required',
        'deduction',
        'score',
        'weight',
        'is_weight_manual',
        'options',
        'min',
        'max',
        'step',
        'value',
        'color',
        'order',
    ];
    protected $casts = [
        'is_required' => 'boolean',
        'deduction' => 'decimal:2',
        'score' => 'float',
        'weight' => 'decimal:2',
        'is_weight_manual' => 'boolean',
        'min' => 'decimal:2',
        'max' => 'decimal:2',
        'step' => 'decimal:2',
        'value' => 'decimal:2',
    ];
    public function setLabelAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['label'] = json_encode($value);
        } else {
            $this->attributes['label'] = $value;
        }
    }
    public function getLabelAttribute($value)
    {
        if (empty($value)) {
            return '';
        }
        if (is_string($value) && $this->isJson($value)) {
            return json_decode($value, true);
        }
        return $value;
    }
    public function setHelperTextAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['helper_text'] = json_encode($value);
        } else {
            $this->attributes['helper_text'] = $value;
        }
    }
    public function getHelperTextAttribute($value)
    {
        if (empty($value)) {
            return '';
        }
        if (is_string($value) && $this->isJson($value)) {
            return json_decode($value, true);
        }
        return $value;
    }
    public function setOptionsAttribute($value)
    {
        if (is_array($value)) {
            $this->attributes['options'] = json_encode($value);
        } elseif (is_string($value)) {
            $this->attributes['options'] = $value;
        } else {
            $this->attributes['options'] = json_encode([]);
        }
    }
    public function getOptionsAttribute($value)
    {
        if (empty($value)) {
            return [];
        }
        if (is_string($value) && $this->isJson($value)) {
            return json_decode($value, true) ?: [];
        }
        return $value ?: [];
    }
    public function hasOptions(): bool
    {
        return in_array($this->type, ['select', 'radio', 'checkbox', 'checklist']);
    }
    public function getOptionsArray(): array
    {
        if (!$this->hasOptions() || empty($this->options)) {
            return [];
        }
        $options = [];
        foreach ($this->options as $option) {
            if (is_array($option) && isset($option['label'])) {
                $options[$option['value'] ?? $option['label']] = $option['label'];
            }
        }
        return $options;
    }
    private function isJson($string)
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
    public function section(): BelongsTo
    {
        return $this->belongsTo(FormSection::class, 'form_section_id');
    }
    public function responses(): HasMany
    {
        return $this->hasMany(FormFieldResponse::class);
    }
}
