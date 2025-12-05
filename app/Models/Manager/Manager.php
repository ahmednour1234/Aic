<?php
namespace App\Models\Manager;
use App\Models\Client;
use App\Models\Branch\Branch;
use App\Traits\HasAuthor;
use App\Traits\HasBranch;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
class Manager extends Authenticatable implements Auditable, JWTSubject, FilamentUser
{
    use HasFactory, Notifiable, SoftDeletes, \OwenIt\Auditing\Auditable, HasRoles, HasAuthor;
    protected string $guard = 'manager';
    protected $fillable = [
        'client_id',
        'name',
        'email',
        'password',
        'status',
        'notes',
        'created_by',
    ];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'status' => 'string',
    ];
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    public function branches()
    {
        return $this->belongsToMany(Branch::class, 'branch_manager');
    }
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($manager) {
            // Auto-generate username on create if not provided
            if (empty($manager->username)) {
                $base = preg_replace('/[^a-z0-9]/', '', strtolower($manager->name ?: ($manager->email ?? 'user')));
                $prefix = substr($base, 0, 4) ?: 'mgr';
                $random = substr(base_convert(bin2hex(random_bytes(4)), 16, 36), 0, 6);
                $manager->username = $prefix . $random;
            }
        });
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [
            'guard' => 'manager',
            'name' => $this->name,
            'email' => $this->email,
        ];
    }

    /**
     * Determine if the manager can access the given panel.
     *
     * @param Panel $panel
     * @return bool
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Only allow access to client panel if manager is active
        if ($panel->getId() === 'client') {
            return $this->status === 'active';
        }

        return false;
    }
}
