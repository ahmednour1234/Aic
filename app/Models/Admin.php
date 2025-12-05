<?php
namespace App\Models;
use App\Traits\HasAuthor;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Auditable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;
class Admin extends Authenticatable implements FilamentUser, \OwenIt\Auditing\Contracts\Auditable, JWTSubject
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, HasPanelShield, Auditable, SoftDeletes, HasAuthor;
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'status',
        'is_super_admin',
        'created_by'
    ];
    protected $hidden = [
        'password',
        'remember_token',
    ];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_super_admin' => 'boolean',
    ];
    public static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            $name = explode(' ', $model->name, 2);
            $model->first_name = $name[0];
            $model->last_name = $name[1] ?? '';
            // Auto-generate username on create if not provided
            if (empty($model->username)) {
                $first = preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($model->first_name ?? '')));
                $last  = preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($model->last_name ?? '')));
                $prefix = substr($first, 0, 1) . substr($last, 0, 3);
                $prefix = strtolower($prefix) ?: 'usr';
                do {
                    $random = substr(base_convert(bin2hex(random_bytes(4)), 16, 36), 0, 6);
                    $username = $prefix . $random;
                } while (DB::table('admins')->where('username', $username)->exists());
                $model->username = $username;
            }
        });
        static::created(function (Admin $user) {
            $user->assignRole('panel_user');
        });
    }
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => "{$this->first_name} {$this->last_name}",
            set: fn ($value) => tap(explode(' ', $value, 2), function ($parts) {
                $this->attributes['first_name'] = $parts[0] ?? '';
                $this->attributes['last_name'] = $parts[1] ?? '';
            })
        );
    }
    public function userAudits()
    {
        return $this->morphMany(\OwenIt\Auditing\Models\Audit::class, 'user');
    }
    public function createdAdmins()
    {
        return $this->hasMany(Admin::class, 'created_by');
    }
    public function clients()
    {
        return $this->belongsToMany(Client::class, 'admin_client')
            ->withTimestamps();
    }
    public function branches()
    {
        return $this->belongsToMany(\App\Models\Branch\Branch::class, 'admin_branch')
            ->withTimestamps();
    }
    public function forms()
    {
        return $this->belongsToMany(Form::class, 'admin_form')
            ->withTimestamps();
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
            'guard' => 'admin',
            'name' => $this->name,
            'email' => $this->email,
        ];
    }
}
