<?php

namespace App\Enum;

enum UserRoleEnum: string
{
    case ADMIN = 'ROLE_ADMIN';
    case USER = 'ROLE_USER';
    case EDITOR = 'ROLE_EDITOR';
    case STAFF = 'ROLE_STAFF';
}
