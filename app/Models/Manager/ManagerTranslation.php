<?php
namespace App\Models\Manager;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ManagerTranslation extends Model
{
    use HasFactory;
    public $timestamps = true;
    protected $fillable = ['name', 'notes', 'locale'];
}
