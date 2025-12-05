<?php
namespace App\Models;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;
class Audit extends Model
{
    use HasFactory, HasRoles;
    protected $table = "audits";
    public function user(): HasOne
    {
        return $this->hasOne(Admin::class, 'id', 'user_id');
    }
}
