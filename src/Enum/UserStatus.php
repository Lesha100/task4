<?php

namespace App\Enum;

enum UserStatus: string
{
    case UNVERIFIED = 'unverified';
    case ACTIVE = 'active';
    case BLOCKED = 'blocked';
}
