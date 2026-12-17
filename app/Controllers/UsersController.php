<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Shield\Entities\User;

class UsersController extends BaseController
{
    protected $usersModel;
    protected $perPage = 50;

    public function __construct()
    {
        $this->usersModel = auth()->getProvider();
    }

    public function index()
    {
        $search = $this->request->getGet('q');
        $groups = config('AuthGroups')->groups;



        if ($search) {
            $this->usersModel
                ->groupStart()
                ->like('users.username', $search)
                ->orLike('users.name', $search)
                ->orLike('users.dni', $search)
                ->orLike('users.id', $search)
                ->groupEnd()
                ->orGroupStart()
                ->where('users.id IN (SELECT user_id FROM ' . $this->usersModel->db->prefixTable('auth_identities') . ' WHERE secret LIKE ' . $this->usersModel->db->escape("%{$search}%") . ' AND type = ' . $this->usersModel->db->escape('email_password') . ')', null, false)
                ->groupEnd();
        }

        $users = $this->usersModel->withIdentities()->paginate($this->perPage, 'users');
        $pager = $this->usersModel->pager;

        $usersWithInfo = [];
        foreach ($users as $user) {
            $userGroups = $user->getGroups();
            $groupKey = !empty($userGroups) ? $userGroups[0] : '';
            $groupTitle = isset($groups[$groupKey]) ? $groups[$groupKey]['title'] : 'Sin rol';

            $email = $user->email;

            $lastLogin = $user->lastLogin();
            $lastLoginDate = $lastLogin && $lastLogin->date ? date('d/m/Y', strtotime((string)$lastLogin->date)) : 'Nunca';
            $lastLoginTime = $lastLogin && $lastLogin->date ? date('H:i', strtotime((string)$lastLogin->date)) : '';

            $usersWithInfo[] = (object)[
                'id'            => $user->id,
                'username'      => $user->username,
                'name'          => $user->name ?? '',
                'dni'           => $user->dni ?? '',
                'profile_pic'   => $user->profile_pic ?? null,
                'email'         => $email,
                'active'        => !$user->isBanned(),
                'group'         => $groupKey,
                'groupTitle'    => $groupTitle,
                'lastLoginDate' => $lastLoginDate,
                'lastLoginTime' => $lastLoginTime,
            ];
        }

        $data = [
            'title'  => 'Gestión de Usuarios',
            'users'  => $usersWithInfo,
            'pager'  => $pager,
            'search' => $search,
            'total'  => count($usersWithInfo),
        ];

        echo view('template/header', $data);
        echo view('users/list', $data);
        echo view('template/footer');
    }

    public function create()
    {
        $manager = new \App\Libraries\UserAccountManager();
        $groups  = $manager->availableGroupsFor(auth()->user(), config('AuthGroups')->groups);

        $data = [
            'title'  => 'Crear Usuario',
            'groups' => $groups,
        ];

        echo view('template/header', $data);
        echo view('users/create', $data);
        echo view('template/footer');
    }

    public function store()
    {
        $manager       = new \App\Libraries\UserAccountManager();
        $allowedGroups = array_keys($manager->availableGroupsFor(auth()->user(), config('AuthGroups')->groups));

        $rules = [
            'email'    => $manager->emailRule(),
            'username' => [
                'label' => 'nombre de usuario',
                'rules' => 'required|alpha_numeric_space|min_length[3]|is_unique[users.username]|not_in_list[otgest,root,admin,system]',
                'errors' => [
                    'is_unique' => 'El nombre de usuario ya está en uso.',
                    'not_in_list' => 'Este nombre de usuario no está permitido.'
                ]
            ],
            'name'         => ['label' => 'nombre completo', 'rules' => 'permit_empty|max_length[100]'],
            'dni'          => $manager->dniRule(),
            'phone'        => $manager->phoneRule(),
            'password'     => ['label' => 'contraseña', 'rules' => 'required|min_length[8]'],
            'pass_confirm' => ['label' => 'confirmar contraseña', 'rules' => 'required|matches[password]'],
            'group'        => ['label' => 'rol/grupo', 'rules' => 'required|in_list[' . implode(',', $allowedGroups) . ']']
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = new User([
            'username' => $this->request->getPost('username'),
            'name'     => trim((string) $this->request->getPost('name')) ?: null,
            'dni'      => $manager->normalizeDni($this->request->getPost('dni')),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'password' => $this->request->getPost('password'),
        ]);
        $user->active = 1; // Siempre activo para evitar el flujo de verificación de correo de Shield

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            if (!$this->usersModel->save($user)) {
                throw new \Exception('Error al guardar el usuario en la base de datos.');
            }
            
            // Shield actualiza el objeto $user con el nuevo ID tras el insert
            $newUserId = $user->id ?? $this->usersModel->getInsertID();
            $userObj = $this->usersModel->findById($newUserId);
            
            if (!$userObj) {
                throw new \Exception('El usuario se guardó pero no se pudo recuperar de la BD.');
            }
            
            $userObj->addGroup($this->request->getPost('group'));

            // Si no se marcó como activo, lo baneamos (desactivamos) de entrada
            if (!$this->request->getPost('active')) {
                $userObj->ban('Desactivado por el administrador');
            }

            $db->transCommit();
            (new \App\Libraries\AuditLogger())->record(
                'users',
                'created',
                'Creó el usuario ' . $userObj->username . ' (' . $this->request->getPost('group') . ')',
                'user',
                (int) $userObj->id
            );
            return redirect()->to('users')->with('message', 'Usuario creado.');
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Error al crear usuario.');
        }
    }

    public function edit($id)
    {
        $user = $this->usersModel->findById($id);
        if (! $user) {
            return redirect()->to('users')->with('error', 'Usuario no encontrado.');
        }

        $manager = new \App\Libraries\UserAccountManager();
        if (!$manager->canManageTarget(auth()->user(), $user)) {
            return redirect()->to('users')->with('error', 'Sin permisos para editar a un superadmin.');
        }

        $data = [
            'title'  => 'Editar Usuario',
            'user'   => $user,
            'groups' => $manager->availableGroupsFor(auth()->user(), config('AuthGroups')->groups),
        ];

        echo view('template/header', $data);
        echo view('users/edit', $data);
        echo view('template/footer');
    }

    public function update($id)
    {
        $user = $this->usersModel->findById($id);
        if (! $user) {
            return redirect()->to('users')->with('error', 'Usuario no encontrado.');
        }

        $manager = new \App\Libraries\UserAccountManager();
        if (!$manager->canManageTarget(auth()->user(), $user)) {
            return redirect()->to('users')->with('error', 'Sin permisos para editar a un superadmin.');
        }

        $allowedGroups = array_keys($manager->availableGroupsFor(auth()->user(), config('AuthGroups')->groups));

        $rules = [
            'username' => [
                'label' => 'nombre de usuario',
                'rules' => 'required|alpha_numeric_space|min_length[3]|is_unique[users.username,id,' . $id . ']|not_in_list[otgest,root]',
                'errors' => [
                    'is_unique' => 'El nombre de usuario ya está en uso.',
                    'not_in_list' => 'Este nombre de usuario no está permitido.'
                ]
            ],
            'name'  => ['label' => 'nombre completo', 'rules' => 'permit_empty|max_length[100]'],
            'dni'   => $manager->dniRule(),
            'email' => $manager->emailRule((int) $id),
            'phone' => $manager->phoneRule(),
            'group' => ['label' => 'rol/grupo', 'rules' => 'required|in_list[' . implode(',', $allowedGroups) . ']']
        ];

        if ($this->request->getPost('password')) {
            $rules['password']     = ['label' => 'contraseña', 'rules' => 'min_length[8]'];
            $rules['pass_confirm'] = ['label' => 'confirmar contraseña', 'rules' => 'required|matches[password]'];
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Validación para evitar que el usuario se desactive a sí mismo
        if (!$this->request->getPost('active') && !$manager->canDeactivateTarget(auth()->user(), $user)) {
            return redirect()->back()->withInput()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->fill([
            'username' => $this->request->getPost('username'),
            'name'     => trim((string) $this->request->getPost('name')) ?: null,
            'dni'      => $manager->normalizeDni($this->request->getPost('dni')),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
        ]);

        if ($this->request->getPost('password')) {
            $user->setPassword($this->request->getPost('password'));
        }

        $this->usersModel->save($user);

        // Update group
        $user->syncGroups($this->request->getPost('group'));

        // Gestor de estado activo/inactivo mediante baneo
        if ($this->request->getPost('active')) {
            $user->unBan();
        } else {
            $user->ban('Desactivado por el administrador');
        }

        (new \App\Libraries\AuditLogger())->record(
            'users',
            'updated',
            'Actualizó el usuario ' . $user->username . ' (' . $this->request->getPost('group') . ')',
            'user',
            (int) $user->id
        );

        return redirect()->to('users')->with('message', 'Usuario actualizado.');
    }

    public function toggleActive($id)
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back();
        }

        $user = $this->usersModel->findById($id);
        if ($user) {
            $manager = new \App\Libraries\UserAccountManager();

            // No permitir desactivarse a sí mismo
            if (!$user->isBanned() && !$manager->canDeactivateTarget(auth()->user(), $user)) {
                return redirect()->to('users')->with('error', 'No puedes desactivar tu cuenta.');
            }

            // No permitir a un admin normal desactivar a un superadmin
            if (!$manager->canManageTarget(auth()->user(), $user)) {
                return redirect()->to('users')->with('error', 'Sin permisos para desactivar superadmin.');
            }

            if ($user->isBanned()) {
                $user->unBan();
                $statusStr = 'activado';
            } else {
                $user->ban('Desactivado por el administrador');
                $statusStr = 'desactivado';
            }

            (new \App\Libraries\AuditLogger())->record(
                'users',
                'toggled_active',
                "Usuario {$user->username} {$statusStr}",
                'user',
                (int) $user->id
            );

            return redirect()->to('users')->with('message', "Usuario {$statusStr}.");
        }

        return redirect()->to('users')->with('error', 'Usuario no encontrado.');
    }

    public function delete($id)
    {
        $user = $this->usersModel->findById($id);
        if ($user) {
            $manager = new \App\Libraries\UserAccountManager();
            if (!$manager->canManageTarget(auth()->user(), $user)) {
                return redirect()->to('users')->with('error', 'Sin permisos para eliminar a un superadmin.');
            }
            try {
                // Eliminar foto de perfil si la tiene (Cumplimiento de Regla 3: Limpieza de Servidor)
                $manager->deleteAvatarFile($user->profile_pic ?? null);
                
                // Borrado en cascada: Eliminar OTs y evidencias (BD + disco) asociadas al usuario
                (new \App\Libraries\OrderLifecycle())->deleteAllForUser((int) $user->id);

                // Borrado en cascada: Eliminar Partes de Postes (BD + firmas/mapas en disco)
                (new \App\Libraries\PoleReportLifecycle())->deleteAllForUser((int) $user->id);

                // Borrado en cascada: Eliminar Plantillas asociadas al usuario
                $templateModel = model('TemplateModel');
                $templateModel->where('plantilla_usr', $user->id)->delete();

                // Borrado en cascada: Eliminar Tareas (Todos) asociadas al usuario
                $todoModel = model('TodoModel');
                $todoModel->where('todo_usr', $user->id)->delete();

                // Borrar usuario de forma definitiva (Hard Delete)
                $deletedUsername = $user->username;
                $deletedUserId   = (int) $user->id;
                $this->usersModel->delete($user->id, true);

                (new \App\Libraries\AuditLogger())->record(
                    'users',
                    'deleted',
                    "Eliminó definitivamente al usuario {$deletedUsername} y sus datos asociados",
                    'user',
                    $deletedUserId
                );

                return redirect()->to('users')->with('message', 'Usuario y sus OTs eliminados definitivamente.');
            } catch (\Throwable $e) {
                return redirect()->to('users')->with('error', 'Error al eliminar usuario: ' . $e->getMessage());
            }
        }

        return redirect()->to('users')->with('error', 'Usuario no encontrado.');
    }

}
