<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Shield\Models\UserModel as ShieldUserModel;

/**
 * Extensión oficial del UserModel de CodeIgniter Shield para permitir
 * persistir los campos de perfil personalizados de OtGest (nombre, teléfono, DNI, avatar y tema).
 */
class UserModel extends ShieldUserModel
{
    protected function initialize(): void
    {
        parent::initialize();

        $this->allowedFields = [
            ...$this->allowedFields,
            'name',
            'phone',
            'dni',
            'profile_pic',
            'theme',
        ];
    }
}
