<?php
namespace App\Livewire;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Admin;
class AdminAuditLogs extends Component
{
    use WithPagination;
    public Admin $admin;
    public $eventFilter = '';
    public $modelFilter = '';
    public $expandedAudits = [];
    protected $paginationTheme = 'tailwind';
    public function mount(Admin $admin)
    {
        $this->admin = $admin;
    }
    public function toggleExpand($auditId)
    {
        if (isset($this->expandedAudits[$auditId])) {
            unset($this->expandedAudits[$auditId]);
        } else {
            $this->expandedAudits[$auditId] = true;
        }
    }
    public function updatedEventFilter()
    {
        $this->resetPage();
    }
    public function updatedModelFilter()
    {
        $this->resetPage();
    }
    
    public function formatValue($value)
    {
        if (is_null($value)) {
            return 'null';
        }
        
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        
        if (is_array($value) || is_object($value)) {
            return json_encode($value, JSON_PRETTY_PRINT);
        }
        
        if (is_string($value) && strlen($value) > 100) {
            return substr($value, 0, 100) . '...';
        }
        
        return $value;
    }
    
    public function render()
    {
        $query = $this->admin->userAudits()->with('user')->latest();
        if ($this->eventFilter) {
            $query->where('event', $this->eventFilter);
        }
        if ($this->modelFilter) {
            $query->where('auditable_type', 'like', '%' . $this->modelFilter);
        }
        $audits = $query->paginate(10);
        return view('livewire.admin-audit-logs', [
            'audits' => $audits
        ]);
    }
}
