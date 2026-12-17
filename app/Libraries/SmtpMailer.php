<?php

namespace App\Libraries;

/**
 * Módulo de configuración SMTP cifrada y despacho de correos.
 *
 * Centraliza en un único seam:
 * - Lectura, guardado y cifrado/descifrado de credenciales SMTP en `settings`.
 * - Resolución de configuración con precedencia clara: overrides explícitos > BD > defaults.
 * - Despacho de correos con transporte inyectable (SMTP en producción, doble/mock en tests).
 */
class SmtpMailer
{
    public const PASSWORD_MASK = '********';

    protected $settings;
    protected $encrypter;
    protected $transport;

    public function __construct($settings = null, $encrypter = null, $transport = null)
    {
        $this->settings  = $settings ?? service('settings');
        $this->encrypter = $encrypter;
        $this->transport = $transport;
    }

    // ---------------------------------------------------------------------
    // Datos para poblar el formulario de ajustes SMTP
    // ---------------------------------------------------------------------
    public function getFormData(): array
    {
        return [
            'fromEmail'   => $this->settings->get('Email.fromEmail'),
            'fromName'    => $this->settings->get('Email.fromName'),
            'smtp_host'   => $this->settings->get('Email.SMTPHost') ?: 'smtp.gmail.com',
            'smtp_user'   => $this->settings->get('Email.SMTPUser'),
            'smtp_pass'   => !empty($this->settings->get('Email.SMTPPass')) ? self::PASSWORD_MASK : '',
            'smtp_port'   => $this->settings->get('Email.SMTPPort') ?: 587,
            'smtp_crypto' => $this->settings->get('Email.SMTPCrypto') ?: 'tls',
            'mailType'    => $this->settings->get('Email.mailType') ?: 'html',
        ];
    }

    // ---------------------------------------------------------------------
    // Guardar ajustes SMTP (cifrando contraseña nueva si aplica)
    // ---------------------------------------------------------------------
    public function saveSettings(array $input): void
    {
        $this->settings->set('Email.fromEmail', $input['fromEmail'] ?? '');
        $this->settings->set('Email.fromName', $input['fromName'] ?? '');
        $this->settings->set('Email.SMTPHost', $input['smtp_host'] ?? '');
        $this->settings->set('Email.SMTPUser', $input['smtp_user'] ?? '');

        $pass = (string) ($input['smtp_pass'] ?? '');
        if ($pass !== '' && $pass !== self::PASSWORD_MASK) {
            try {
                $encrypted = base64_encode($this->getEncrypter()->encrypt($pass));
                $this->settings->set('Email.SMTPPass', $encrypted);
            } catch (\Throwable $e) {
                log_message('error', 'SmtpMailer: error al encriptar contraseña SMTP: ' . $e->getMessage());
            }
        }

        $this->settings->set('Email.SMTPPort', (int) ($input['smtp_port'] ?? 587));
        $this->settings->set('Email.SMTPCrypto', $input['smtp_crypto'] ?? '');
        $this->settings->set('Email.mailType', $input['mailType'] ?? 'html');
    }

    // ---------------------------------------------------------------------
    // Resolver configuración SMTP (overrides explícitos > BD > defaults)
    // ---------------------------------------------------------------------
    public function resolveConfig(array $overrides = []): array
    {
        $dbHost = $this->settings->get('Email.SMTPHost');
        $host   = $this->pickNonEmpty($overrides['SMTPHost'] ?? null, $dbHost);

        if ($host === null || $host === '') {
            return [];
        }

        $passOverride = $overrides['SMTPPass'] ?? null;
        if (is_string($passOverride) && $passOverride !== '' && $passOverride !== self::PASSWORD_MASK) {
            $password = $passOverride;
        } else {
            $password = $this->decryptStoredPassword();
        }

        $port = $this->pickNonEmpty($overrides['SMTPPort'] ?? null, $this->settings->get('Email.SMTPPort'));
        $crypto = array_key_exists('SMTPCrypto', $overrides)
            ? (string) $overrides['SMTPCrypto']
            : (string) ($this->settings->get('Email.SMTPCrypto') ?? 'tls');

        return [
            'protocol'   => (string) ($overrides['protocol'] ?? 'smtp'),
            'SMTPHost'   => (string) $host,
            'SMTPUser'   => (string) ($this->pickNonEmpty($overrides['SMTPUser'] ?? null, $this->settings->get('Email.SMTPUser')) ?? ''),
            'SMTPPass'   => $password,
            'SMTPPort'   => (int) ($port ?: 587),
            'SMTPCrypto' => $crypto,
            'mailType'   => (string) ($this->pickNonEmpty($overrides['mailType'] ?? null, $this->settings->get('Email.mailType')) ?: 'html'),
            'charset'    => (string) ($overrides['charset'] ?? 'utf-8'),
            'newline'    => (string) ($overrides['newline'] ?? "\r\n"),
        ];
    }

    // ---------------------------------------------------------------------
    // Resolver remitente (overrides > BD > SMTPUser > fallback)
    // ---------------------------------------------------------------------
    public function resolveSender(array $overrides = []): array
    {
        $smtpUser  = $this->pickNonEmpty($overrides['SMTPUser'] ?? null, $this->settings->get('Email.SMTPUser'));
        $fromEmail = $this->pickNonEmpty(
            $overrides['fromEmail'] ?? null,
            $this->settings->get('Email.fromEmail'),
            $smtpUser,
            'no-reply@tudominio.com'
        );
        $fromName = $this->pickNonEmpty(
            $overrides['fromName'] ?? null,
            $this->settings->get('Email.fromName'),
            'OtGest'
        );

        return [
            'email' => (string) $fromEmail,
            'name'  => (string) $fromName,
        ];
    }

    // ---------------------------------------------------------------------
    // Despachar correo con transporte inyectable
    // ---------------------------------------------------------------------
    public function send(string $to, string $subject, string $htmlBody, array $options = []): array
    {
        $smtpOverrides = $options['smtp_overrides'] ?? [];
        $config        = $this->resolveConfig($smtpOverrides);
        $sender        = $this->resolveSender(array_merge($smtpOverrides, [
            'fromEmail' => $options['from_email'] ?? null,
            'fromName'  => $options['from_name'] ?? null,
        ]));

        $transport = $this->transport ?? \Config\Services::email(null, false);
        if (method_exists($transport, 'clear')) {
            $transport->clear(true);
        }

        if (!empty($config)) {
            $transport->initialize($config);
        }

        $transport->setFrom($sender['email'], $sender['name']);
        $transport->setTo($to);
        $transport->setSubject($subject);
        $transport->setMessage($htmlBody);

        foreach (($options['attachments'] ?? []) as $filePath) {
            if (is_string($filePath) && $filePath !== '') {
                $transport->attach($filePath);
            }
        }

        $ok = (bool) $transport->send();
        $debug = '';
        if (!$ok && method_exists($transport, 'printDebugger')) {
            $debug = (string) $transport->printDebugger(['headers']);
        }

        return [
            'ok'    => $ok,
            'debug' => $debug,
        ];
    }

    // ---------------------------------------------------------------------
    // Descifrado único de Email.SMTPPass
    // ---------------------------------------------------------------------
    protected function decryptStoredPassword(): string
    {
        $encryptedPass = $this->settings->get('Email.SMTPPass');
        if (empty($encryptedPass)) {
            return '';
        }

        try {
            return (string) $this->getEncrypter()->decrypt(base64_decode((string) $encryptedPass));
        } catch (\Throwable $e) {
            log_message('error', 'SmtpMailer: error desencriptando contraseña SMTP: ' . $e->getMessage());
            return '';
        }
    }

    protected function getEncrypter()
    {
        if ($this->encrypter === null) {
            $this->encrypter = \Config\Services::encrypter();
        }

        return $this->encrypter;
    }

    protected function pickNonEmpty(...$values)
    {
        foreach ($values as $v) {
            if ($v !== null && $v !== '') {
                return $v;
            }
        }

        return null;
    }
}
