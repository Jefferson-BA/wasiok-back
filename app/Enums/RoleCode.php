<?php

namespace App\Enums;

enum RoleCode: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
    case Owner = 'propietario';
    case Tenant = 'inquilino';
}
