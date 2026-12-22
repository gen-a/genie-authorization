<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests\Fixtures;

use Genie\Authorization\Concerns\HasRolesAndPermissions;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasRolesAndPermissions;

    protected $table = 'users';

    protected $guarded = [];
}
