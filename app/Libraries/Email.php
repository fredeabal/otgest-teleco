<?php

namespace App\Libraries;

class Email extends \CodeIgniter\Email\Email
{
    /**
     * Inicializa el transporte de correo aplicando los ajustes SMTP de BD
     * sin pisar nunca una configuración explícita pasada por array (p.ej. smtpTest).
     */
    public function initialize($config = null)
    {
        $mailer = new SmtpMailer();

        if (is_array($config)) {
            $resolved = $mailer->resolveConfig($config);
            if (!empty($resolved)) {
                $config = array_merge($resolved, $config);
            }
        } else {
            $dbConfig = $mailer->resolveConfig();
            if (!empty($dbConfig)) {
                if (is_object($config)) {
                    foreach ($dbConfig as $k => $v) {
                        $config->{$k} = $v;
                    }
                } else {
                    $config = $dbConfig;
                }
            }
        }

        if (is_object($config) && isset($config->SMTPPort)) {
            $config->SMTPPort = (int) $config->SMTPPort;
        } elseif (is_array($config) && isset($config['SMTPPort'])) {
            $config['SMTPPort'] = (int) $config['SMTPPort'];
        }

        parent::initialize($config);

        $this->SMTPPort = (int) $this->SMTPPort;

        $sender = $mailer->resolveSender();
        if (!empty($sender['email'])) {
            $this->setFrom($sender['email'], $sender['name']);
        }

        return $this;
    }
}
