<?php
namespace App\Helpers;
use App\Models\Admin;
use Filament\Facades\Filament;
trait HasAuthor
{
    public static function bootHasAuthor(): void{
        parent::creating(function($query){
            if ($query->author_id)
                return;
            $user = Filament::auth()->user();
            if ($user) {
                $query->author_id = $user->id;
            }
        });
    }
    public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Admin::class, 'author_id');
    }
    public function user(){
        return $this->belongsTo(Admin::class, 'author_id');
    }
}
