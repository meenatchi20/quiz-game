<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use App\Support\Constants;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     * 
     * 
     */

    protected $connection = 'mysql';

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'mobile',
        'password',
        'email_verified_at',
        'is_verified',
        'is_active',
        'last_login_at',
        'failed_attempts',
        'lockout_time',
        'recovery_token',
        'is_deleted',
        'created_by',
        'updated_by',
        'role'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'recovery_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)->first();
    }
}
