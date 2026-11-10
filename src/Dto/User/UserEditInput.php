<?php

namespace App\Dto\User;

use App\Enum\UserRoleEnum;

class UserEditInput
{
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $username = null;
    public ?UserRoleEnum $role = null;
}
