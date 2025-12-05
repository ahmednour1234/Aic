<?php
namespace App\Models;
use App\Traits\HasAuthor;
use App\Traits\HasForm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;
class Visit extends Model implements Auditable
{
    use HasFactory, SoftDeletes, AuditableTrait, HasAuthor, HasForm;
    protected $fillable = [
        'admin_id',
        'client_id',
        'branch_id',
        'form_id',
        'status',
        'visit_at',
        'check_in',
        'check_out',
        'notes',
        'created_by',
    ];
    protected $casts = [
        'visit_at' => 'datetime',
        'check_in' => 'datetime',
        'check_out' => 'datetime',
        'status' => 'string',
    ];
    
    protected static function boot()
    {
        parent::boot();
        
        // Automatically snapshot form structure when visit is created
        static::created(function ($visit) {
            if ($visit->form_id && !$visit->formSubmission()->exists()) {
                $visit->load([
                    'form.sections' => function($query) {
                        $query->orderBy('order');
                    },
                    'form.sections.subsections' => function($query) {
                        $query->orderBy('order');
                    },
                    'form.sections.subsections.fields' => function($query) {
                        $query->orderBy('order');
                    },
                    'form.sections.fields' => function($query) {
                        $query->orderBy('order');
                    }
                ]);
                
                $visit->createFormSnapshot();
            }
        });
    }
    
    /**
     * Create a snapshot of the form structure for this visit
     */
    public function createFormSnapshot(): void
    {
        if (!$this->form) {
            return;
        }
        
        $snapshotData = [
            'sections' => [],
            'field_comments' => [],
            'is_locked' => false
        ];
        
        // Snapshot top-level sections
        foreach ($this->form->sections->whereNull('parent_section_id') as $section) {
            $sectionData = [
                'id' => $section->id,
                'title' => $section->title,
                'description' => $section->description,
                'weight' => $section->weight,
                'deduction' => $section->deduction,
                'additional_deduction' => 0,
                'parent_section_id' => $section->parent_section_id,
                'display_as_individual' => $section->display_as_individual ?? false,
                'order' => $section->order,
                'subsections' => [],
                'fields' => []
            ];
            
            // Snapshot section-level fields
            foreach ($section->fields as $field) {
                $sectionData['fields'][] = $this->snapshotField($field);
            }
            
            // Snapshot subsections
            foreach ($section->subsections as $subsection) {
                $subsectionData = [
                    'id' => $subsection->id,
                    'title' => $subsection->title,
                    'weight' => $subsection->weight,
                    'display_as_individual' => $subsection->display_as_individual ?? false,
                    'order' => $subsection->order ?? 0,
                    'fields' => []
                ];
                
                foreach ($subsection->fields as $field) {
                    $subsectionData['fields'][] = $this->snapshotField($field);
                }
                
                $sectionData['subsections'][] = $subsectionData;
            }
            
            $snapshotData['sections'][] = $sectionData;
        }
        
        // Create FormSubmission with snapshot
        FormSubmission::create([
            'visit_id' => $this->id,
            'form_id' => $this->form_id,
            'submission_data' => $snapshotData,
            'total_score' => 100,
            'pass_fail_status' => 'pass',
            'total_deductions' => 0,
            'na_field_count' => 0,
            'submitted_by' => null,
            'submitted_at' => null
        ]);
    }
    
    /**
     * Snapshot a single field with default values
     */
    protected function snapshotField($field): array
    {
        $defaultAnswer = null;
        
        // Set default answer based on field type
        switch ($field->type) {
            case 'boolean':
                $defaultAnswer = 1; // Yes/True by default
                break;
            case 'number-range':
                $defaultAnswer = $field->max ?? 100; // Max score by default
                break;
            case 'checklist':
                // All options checked by default
                $optionCount = is_array($field->options) ? count($field->options) : 0;
                $defaultAnswer = array_fill(0, $optionCount, 1);
                break;
        }
        
        return [
            'id' => $field->id,
            'label' => $field->label,
            'type' => $field->type,
            'helper_text' => $field->helper_text,
            'is_required' => $field->is_required,
            'score' => $field->score,
            'weight' => $field->weight,
            'deduction' => $field->deduction,
            'options' => $field->options,
            'min' => $field->min,
            'max' => $field->max,
            'step' => $field->step,
            'color' => $field->color,
            'order' => $field->order,
            'answer' => $defaultAnswer,
            'is_na' => true, // All fields applicable by default
            'na_options' => [], // No options marked as N/A by default
        ];
    }
    
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Branch\Branch::class);
    }
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
    public function formSubmission(): HasOne
    {
        return $this->hasOne(FormSubmission::class);
    }
    public function hasSubmission(): bool
    {
        return $this->status === 'completed' && $this->formSubmission()->exists();
    }
    public function hasFormData(): bool
    {
        return $this->formSubmission()->exists();
    }
    public function isLocked(): bool
    {
        $submission = $this->formSubmission;
        if (!$submission || !$submission->submission_data) {
            return false;
        }
        return $submission->submission_data['is_locked'] ?? false;
    }
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
    public function scopeStatus($query, $status)
    {
        return $query->where('status', $status);
    }
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['pending', 'in_progress']);
    }
    
    public function scopeWithRelations($query)
    {
        return $query->with(['admin', 'client', 'branch.translations', 'form', 'formSubmission']);
    }
}
