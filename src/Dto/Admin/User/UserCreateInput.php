<?php

namespace App\Dto\Admin\User;

use App\Enum\UserRoleEnum;

class UserCreateInput
{
    public ?string $email = null;
    public ?string $password = null;
    public ?UserRoleEnum $role = null;
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $username = null;
}
