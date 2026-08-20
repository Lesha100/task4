<?php

namespace App\Enum;

enum UserAction: string
{
    case BLOCK = 'block';
    case UNBLOCK = 'unblock';
    case DELETE = 'delete';
    case DELETE_UNVERIFIED = 'delete_unverified';
}
