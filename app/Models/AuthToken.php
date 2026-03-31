<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class AuthToken extends Model
{
    use HasFactory;
    protected $connection = 'mysql';
    protected $table = 'auth_tokens';


    protected $fillable = [
        'user_id',
        'token',
        'expires_at',
        'revoked_at',
        'role_id',
        'default_app_id'
    ];

    protected $dates = ['expires_at', 'revoked_at'];

    protected $casts = ['default_app_id' => 'array'];

    public $timestamps = true;

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public static function findActiveByToken(string $token)
    {
        return self::where('token', $token)
            ->whereNull('revoked_at')
            ->first();
    }
}