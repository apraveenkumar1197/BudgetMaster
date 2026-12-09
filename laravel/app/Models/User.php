<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile_no',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'authenticator_secret',
        'authenticator_last_step',
        'authenticator_setup_email_hash',
        'authenticator_pending_secret',
        'authenticator_setup_expires_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'authenticator_secret' => 'encrypted',
        'authenticator_pending_secret' => 'encrypted',
        'authenticator_enabled_at' => 'datetime',
        'authenticator_setup_expires_at' => 'datetime',
    ];



    public function scopeEmail($query,$email)
    {
        return $query->where('email', $email);
    }




    public function validateForPassportPasswordGrant($otp)
    {
        return $this->otp == $otp;
    }

    public function OauthAcessToken(){
        return $this->hasMany('\App\OauthAccessToken');
    }
}
