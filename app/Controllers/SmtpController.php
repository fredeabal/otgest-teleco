<?php

namespace App\Controllers;

use App\Libraries\SmtpMailer;

class SmtpController extends BaseController
{
    protected SmtpMailer $mailer;

    public function __construct()
    {
        $this->mailer = new SmtpMailer();
    }

    // ---------------------------------------------------------------------
    // Mostrar formulario de ajustes SMTP
    // ---------------------------------------------------------------------
    public function smtp()
    {
        $data = $this->mailer->getFormData();

        echo view('template/header', ['title' => 'Ajustes SMTP']);
        echo view('settings/smtp', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Actualizar ajustes SMTP
    // ---------------------------------------------------------------------
    public function smtpUpdate()
    {
        $rules = [
            'smtp_host' => 'required',
            'smtp_port' => 'required|numeric',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->mailer->saveSettings([
            'fromEmail'   => $this->request->getPost('fromEmail'),
            'fromName'    => $this->request->getPost('fromName'),
            'smtp_host'   => $this->request->getPost('smtp_host'),
            'smtp_user'   => $this->request->getPost('smtp_user'),
            'smtp_pass'   => $this->request->getPost('smtp_pass'),
            'smtp_port'   => $this->request->getPost('smtp_port'),
            'smtp_crypto' => $this->request->getPost('smtp_crypto'),
            'mailType'    => $this->request->getPost('mailType'),
        ]);

        (new \App\Libraries\AuditLogger())->record(
            'settings',
            'updated',
            'Actualizó la configuración SMTP (' . (string) $this->request->getPost('smtp_host') . ':' . (string) $this->request->getPost('smtp_port') . ')'
        );

        return redirect()->back()->with('message', 'Ajustes SMTP guardados exitosamente.');
    }

    // ---------------------------------------------------------------------
    // Enviar correo de prueba SMTP
    // ---------------------------------------------------------------------
    public function smtpTest()
    {
        $user       = auth()->user();
        $adminEmail = '';
        if ($user) {
            $identities = $user->getIdentities();
            if (!empty($identities)) {
                $adminEmail = (string) $identities[0]->secret;
            }
        }

        if ($adminEmail === '') {
            return redirect()->back()->with('error', 'No se encontró un email válido asociado a tu cuenta.');
        }

        $smtpOverrides = [
            'SMTPHost'   => $this->request->getPost('smtp_host'),
            'SMTPUser'   => $this->request->getPost('smtp_user'),
            'SMTPPass'   => $this->request->getPost('smtp_pass'),
            'SMTPPort'   => $this->request->getPost('smtp_port'),
            'SMTPCrypto' => (string) $this->request->getPost('smtp_crypto'),
        ];

        $logoUrl = base_url('assets/images/logos/email-logo.png');
        $body    = view('emails/smtp_test', [
            'logoUrl' => $logoUrl,
            'appUrl'  => base_url(),
        ]);

        $result = $this->mailer->send($adminEmail, 'Prueba de Conexión SMTP', $body, [
            'smtp_overrides' => $smtpOverrides,
            'from_email'     => $this->request->getPost('fromEmail'),
            'from_name'      => $this->request->getPost('fromName') ?: 'Prueba de Sistema',
        ]);

        if ($result['ok']) {
            return redirect()->to(base_url('settings/smtp'))->with('message', "¡Conexión exitosa! Se ha enviado un correo de prueba a {$adminEmail}");
        }

        log_message('error', 'Error en test SMTP: ' . $result['debug']);
        return redirect()->to(base_url('settings/smtp'))->with('error', 'Error al conectar con SMTP.');
    }
}
