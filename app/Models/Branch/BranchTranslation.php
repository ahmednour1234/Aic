<?php
namespace App\Models\Branch;
use Illuminate\Database\Eloquent\Model;
class BranchTranslation extends Model
{
    public $timestamps = true;
    protected $fillable = ['name', 'description', 'notes', 'locale'];
}
