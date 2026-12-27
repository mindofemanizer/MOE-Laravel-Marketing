<?php

namespace Moe\Marketing\Tests\Stubs;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'referral_slug',
        'referred_by_user_id',
        'attribution_source',
        'attributed_at',
    ];
}
