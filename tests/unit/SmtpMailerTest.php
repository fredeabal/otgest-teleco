<?php

namespace Tests\Unit;

use App\Libraries\SmtpMailer;
use CodeIgniter\Test\CIUnitTestCase;

final class SmtpMailerTest extends CIUnitTestCase
{
    private function makeInMemorySettings(array $initial = []): object
    {
        return new class ($initial) {
            public array $store;

            public function __construct(array $initial)
            {
                $this->store = $initial;
            }

            public function get(string $key)
            {
                return $this->store[$key] ?? null;
            }

            public function set(string $key, $value): void
            {
                $this->store[$key] = $value;
            }
        };
    }

    private function makeFakeEncrypter(): object
    {
        return new class () {
            public function encrypt(string $data): string
            {
                return 'ENC:' . strrev($data);
            }

            public function decrypt(string $data): string
            {
                return strrev(substr($data, 4));
            }
        };
    }

    private function makeFakeTransport(bool $shouldSucceed = true): object
    {
        return new class ($shouldSucceed) {
            public array $initializedConfig = [];
            public array $from              = [];
            public string $to               = '';
            public string $subject          = '';
            public string $message          = '';
            public array $attachments       = [];
            private bool $shouldSucceed;

            public function __construct(bool $shouldSucceed)
            {
                $this->shouldSucceed = $shouldSucceed;
            }

            public function clear(bool $clearAttachments = false): self
            {
                $this->attachments = [];
                return $this;
            }

            public function initialize(array $config): self
            {
                $this->initializedConfig = $config;
                return $this;
            }

            public function setFrom(string $email, string $name = ''): self
            {
                $this->from = ['email' => $email, 'name' => $name];
                return $this;
            }

            public function setTo(string $to): self
            {
                $this->to = $to;
                return $this;
            }

            public function setSubject(string $subject): self
            {
                $this->subject = $subject;
                return $this;
            }

            public function setMessage(string $message): self
            {
                $this->message = $message;
                return $this;
            }

            public function attach(string $path): self
            {
                $this->attachments[] = $path;
                return $this;
            }

            public function send(): bool
            {
                return $this->shouldSucceed;
            }

            public function printDebugger(array $include = []): string
            {
                return $this->shouldSucceed ? '' : 'SMTP connection refused';
            }
        };
    }

    public function testSaveSettingsEncryptsPasswordAndIgnoresMask(): void
    {
        $settings  = $this->makeInMemorySettings();
        $encrypter = $this->makeFakeEncrypter();
        $mailer    = new SmtpMailer($settings, $encrypter);

        $mailer->saveSettings([
            'fromEmail'   => 'noreply@otgest.test',
            'fromName'    => 'OtGest',
            'smtp_host'   => 'smtp.saved.test',
            'smtp_user'   => 'user@otgest.test',
            'smtp_pass'   => 's3cr3t!',
            'smtp_port'   => '587',
            'smtp_crypto' => 'tls',
            'mailType'    => 'html',
        ]);

        $savedEncrypted = $settings->get('Email.SMTPPass');
        $this->assertNotEmpty($savedEncrypted);
        $this->assertNotSame('s3cr3t!', $savedEncrypted);
        $this->assertSame(SmtpMailer::PASSWORD_MASK, $mailer->getFormData()['smtp_pass']);

        // Guardar con la máscara no debe sobreescribir la contraseña cifrada
        $mailer->saveSettings([
            'fromEmail'   => 'noreply@otgest.test',
            'fromName'    => 'OtGest',
            'smtp_host'   => 'smtp.saved.test',
            'smtp_user'   => 'user@otgest.test',
            'smtp_pass'   => SmtpMailer::PASSWORD_MASK,
            'smtp_port'   => '465',
            'smtp_crypto' => 'ssl',
            'mailType'    => 'html',
        ]);

        $this->assertSame($savedEncrypted, $settings->get('Email.SMTPPass'));
        $this->assertSame(465, $settings->get('Email.SMTPPort'));
    }

    public function testResolveConfigGivesPrecedenceToExplicitOverridesOverStoredSettings(): void
    {
        $encrypter = $this->makeFakeEncrypter();
        $settings  = $this->makeInMemorySettings([
            'Email.SMTPHost'   => 'smtp.bd-vieja.test',
            'Email.SMTPUser'   => 'old@bd.test',
            'Email.SMTPPass'   => base64_encode($encrypter->encrypt('oldpass')),
            'Email.SMTPPort'   => 587,
            'Email.SMTPCrypto' => 'tls',
        ]);

        $mailer = new SmtpMailer($settings, $encrypter);

        // Sin overrides usa BD
        $fromDb = $mailer->resolveConfig();
        $this->assertSame('smtp.bd-vieja.test', $fromDb['SMTPHost']);
        $this->assertSame('oldpass', $fromDb['SMTPPass']);

        // Con overrides (como en smtpTest) los datos del formulario ganan sobre BD
        $withOverrides = $mailer->resolveConfig([
            'SMTPHost'   => 'smtp.nuevo-form.test',
            'SMTPUser'   => 'new@form.test',
            'SMTPPass'   => 'newpass',
            'SMTPPort'   => 465,
            'SMTPCrypto' => 'ssl',
        ]);

        $this->assertSame('smtp.nuevo-form.test', $withOverrides['SMTPHost']);
        $this->assertSame('new@form.test', $withOverrides['SMTPUser']);
        $this->assertSame('newpass', $withOverrides['SMTPPass']);
        $this->assertSame(465, $withOverrides['SMTPPort']);
        $this->assertSame('ssl', $withOverrides['SMTPCrypto']);
    }

    public function testSendDispatchesViaInjectedTransportWithAttachmentsAndOverrides(): void
    {
        $encrypter = $this->makeFakeEncrypter();
        $settings  = $this->makeInMemorySettings([
            'Email.fromEmail' => 'sistema@otgest.test',
            'Email.fromName'  => 'OtGest',
            'Email.SMTPHost'  => 'smtp.prod.test',
            'Email.SMTPUser'  => 'sistema@otgest.test',
            'Email.SMTPPass'  => base64_encode($encrypter->encrypt('prodpass')),
            'Email.SMTPPort'  => 587,
        ]);
        $transport = $this->makeFakeTransport(true);
        $mailer    = new SmtpMailer($settings, $encrypter, $transport);

        $result = $mailer->send(
            'destino@cliente.test',
            'Reporte mensual',
            '<p>Hola</p>',
            [
                'attachments'    => ['/tmp/reporte.pdf'],
                'smtp_overrides' => ['SMTPHost' => 'smtp.override.test'],
            ]
        );

        $this->assertTrue($result['ok']);
        $this->assertSame('smtp.override.test', $transport->initializedConfig['SMTPHost']);
        $this->assertSame('destino@cliente.test', $transport->to);
        $this->assertSame('Reporte mensual', $transport->subject);
        $this->assertSame(['/tmp/reporte.pdf'], $transport->attachments);
    }

    public function testSendReturnsDebugInfoOnFailure(): void
    {
        $settings  = $this->makeInMemorySettings(['Email.SMTPHost' => 'smtp.fail.test']);
        $transport = $this->makeFakeTransport(false);
        $mailer    = new SmtpMailer($settings, $this->makeFakeEncrypter(), $transport);

        $result = $mailer->send('a@b.test', 'Test', '<p>Body</p>');

        $this->assertFalse($result['ok']);
        $this->assertSame('SMTP connection refused', $result['debug']);
    }
}
