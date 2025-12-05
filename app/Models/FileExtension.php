<?php
namespace App\Models;
use App\Helpers\HasAuthor;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;
class FileExtension extends Model implements Auditable
{
    use HasFactory, HasAuthor, \OwenIt\Auditing\Auditable;
    protected $guarded = ['id', 'created_at', 'updated_at'];
}
