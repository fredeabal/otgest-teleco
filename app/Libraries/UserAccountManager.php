<?php

namespace App\Libraries;

/**
 * Módulo de gobierno de cuentas de usuario, reglas de validación compartidas
 * y ciclo de vida de avatares sobre CodeIgniter Shield.
 */
class UserAccountManager
{
    public const ALLOWED_THEMES = ['light', 'dark', 'system'];

    protected string $avatarDir;

    public function __construct(?string $avatarDir = null)
    {
        $base            = $avatarDir ?? (defined('FCPATH') ? FCPATH . 'uploads/profile' : 'uploads/profile');
        $this->avatarDir = rtrim($base, '/\\');
    }

    // ---------------------------------------------------------------------
    // Grupos asignables según el rol del actor
    // ---------------------------------------------------------------------
    public function availableGroupsFor(?object $actor, array $allGroups): array
    {
        if (!$this->isSuperadmin($actor)) {
            unset($allGroups['superadmin']);
        }

        return $allGroups;
    }

    // ---------------------------------------------------------------------
    // Comprobar si el actor puede editar/desactivar/eliminar a un usuario
    // ---------------------------------------------------------------------
    public function canManageTarget(?object $actor, object $target): bool
    {
        if ($this->isSuperadmin($target) && !$this->isSuperadmin($actor)) {
            return false;
        }

        return true;
    }

    // ---------------------------------------------------------------------
    // Impedir que un usuario desactive su propia cuenta
    // ---------------------------------------------------------------------
    public function canDeactivateTarget(?object $actor, object $target): bool
    {
        if ($actor === null || !isset($actor->id, $target->id)) {
            return false;
        }

        return (int) $actor->id !== (int) $target->id;
    }

    // ---------------------------------------------------------------------
    // Reglas de validación compartidas (UsersController + ProfileController)
    // ---------------------------------------------------------------------
    public function emailRule(?int $ignoreUserId = null): array
    {
        $uniqueRule = $ignoreUserId !== null
            ? "is_unique[auth_identities.secret,user_id,{$ignoreUserId}]"
            : 'is_unique[auth_identities.secret]';

        return [
            'label'  => 'correo electrónico',
            'rules'  => "required|valid_email|{$uniqueRule}",
            'errors' => [
                'is_unique' => 'El correo electrónico ya está en uso.',
            ],
        ];
    }

    public function phoneRule(): array
    {
        return [
            'label'  => 'teléfono',
            'rules'  => 'permit_empty|max_length[20]|regex_match[/^\+[0-9 \-\.]{7,20}$/]',
            'errors' => [
                'regex_match' => 'El teléfono debe incluir el código de país (ej: +34 o +58).',
            ],
        ];
    }

    public function dniRule(): array
    {
        return [
            'label'  => 'DNI / NIF',
            'rules'  => 'permit_empty|max_length[20]|regex_match[/^[A-Za-z0-9\- ]{5,20}$/]',
            'errors' => [
                'max_length'  => 'El DNI / NIF no puede superar los 20 caracteres.',
                'regex_match' => 'El DNI / NIF solo puede contener letras, números y guiones (entre 5 y 20 caracteres).',
            ],
        ];
    }

    public function normalizeDni(?string $dni): ?string
    {
        if ($dni === null) {
            return null;
        }

        $clean = strtoupper(preg_replace('/\s+/', '', trim($dni)));

        return $clean !== '' ? $clean : null;
    }

    public function avatarValidationRules(): array
    {
        return [
            'profile_pic' => [
                'label' => 'Foto de Perfil',
                'rules' => [
                    'uploaded[profile_pic]',
                    'is_image[profile_pic]',
                    'mime_in[profile_pic,image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                    'max_size[profile_pic,2048]',
                ],
            ],
        ];
    }

    public function normalizeTheme(?string $theme): string
    {
        return in_array($theme, self::ALLOWED_THEMES, true) ? $theme : 'system';
    }

    // ---------------------------------------------------------------------
    // Gestión de archivos de avatar en disco
    // ---------------------------------------------------------------------
    public function getAvatarDir(): string
    {
        return $this->avatarDir;
    }

    public function ensureAvatarDir(): void
    {
        if (!is_dir($this->avatarDir)) {
            mkdir($this->avatarDir, 0755, true);
        }
    }

    public function deleteAvatarFile(?string $filename): bool
    {
        if ($filename === null || trim($filename) === '') {
            return false;
        }

        $safeName = basename($filename);
        if ($safeName === '') {
            return false;
        }

        $path = $this->avatarDir . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return false;
        }

        if (!@unlink($path)) {
            log_message('warning', "UserAccountManager: no se pudo eliminar el avatar '{$path}'.");
            return false;
        }

        return true;
    }

    protected function isSuperadmin(?object $user): bool
    {
        if ($user === null || !method_exists($user, 'inGroup')) {
            return false;
        }

        return (bool) $user->inGroup('superadmin');
    }
}
