<?php

namespace App\Controllers;

use CodeIgniter\Files\File;
use CodeIgniter\Shield\Models\UserModel;

class ProfileController extends BaseController
{
    // ---------------------------------------------------------------------
    // Muestra la vista principal
    // ---------------------------------------------------------------------
    public function index()
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->to(base_url('login'))->with('error', 'Usuario no encontrado.');
        }

        $data = [
            'title' => 'Mi Perfil de Usuario',
            'user'  => $user,
        ];

        echo view('template/header', $data);
        echo view('user/profile', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Actualiza los datos del perfil
    // ---------------------------------------------------------------------
    public function update()
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back();
        }

        $user = auth()->user();
        if (!$user) {
            return redirect()->to(base_url('login'))->with('error', 'Sesión expirada.');
        }

        $manager = new \App\Libraries\UserAccountManager();

        $rules = [
            'username' => [
                'rules'  => "required|min_length[3]|max_length[30]|is_unique[users.username,id,{$user->id}]",
                'errors' => [
                    'is_unique' => 'El nombre de usuario ya está en uso.',
                ],
            ],
            'name'  => 'permit_empty|max_length[100]',
            'email' => $manager->emailRule((int) $user->id),
            'phone' => $manager->phoneRule(),
            'theme' => [
                'label'  => 'tema',
                'rules'  => 'permit_empty|in_list[light,dark,system]',
                'errors' => [
                    'in_list' => 'El tema seleccionado no es válido.',
                ],
            ],
        ];

        // Si se va a cambiar la contraseña
        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $rules['password']         = 'required|min_length[8]';
            $rules['password_confirm'] = 'required|matches[password]';
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $theme = $manager->normalizeTheme($this->request->getPost('theme'));

        // Llenar datos base
        $fillData = [
            'username' => $this->request->getPost('username'),
            'name'     => $this->request->getPost('name'),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'theme'    => $theme,
        ];

        if (!empty($password)) {
            $fillData['password'] = $password;
        }

        $user->fill($fillData);

        // Gestión de la foto de perfil
        $img = $this->request->getFile('profile_pic');
        if ($img && $img->isValid() && !$img->hasMoved()) {
            if ($this->validate($manager->avatarValidationRules())) {
                $newName = $img->getRandomName();
                $manager->ensureAvatarDir();
                $img->move($manager->getAvatarDir(), $newName);

                // Borrar foto antigua si existe
                $manager->deleteAvatarFile($user->profile_pic ?? null);
                $user->profile_pic = $newName;
            } else {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }
        }

        // Guardar usuario
        $usersModel = new UserModel();
        try {
            $usersModel->save($user);

            // Guardar el tema explícitamente directo en BD (evita restricciones de Shield)
            $db = \Config\Database::connect();
            $db->table('users')->where('id', $user->id)->update([
                'theme' => $theme
            ]);
        } catch (\Exception $e) {
            log_message('error', '[ProfileUpdate] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            return redirect()->back()->withInput()->with('error', 'Error al guardar: ' . $e->getMessage());
        }

        return redirect()->to('profile')->with('message', 'Perfil actualizado.');
    }
}
