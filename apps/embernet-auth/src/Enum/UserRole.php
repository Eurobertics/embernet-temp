<?php

declare(strict_types=1);

namespace EmberNet\Auth\Enum;

enum UserRole: string
{
    case User = 'ROLE_USER';
    case Admin = 'ROLE_ADMIN';
}
