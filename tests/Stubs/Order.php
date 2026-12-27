<?php

declare(strict_types=1);

namespace Moe\Marketing\Tests\Stubs;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}
