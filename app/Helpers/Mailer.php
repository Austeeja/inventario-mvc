<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\View;
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

/**
 * Envío de correo con PHPMailer (SMTP) o, en desarrollo, registro en storage/logs/mail.log.
 */
final class Mailer
{
    /**
     * @param string $template vista en app/Views/emails (sin extensión)
     * @throws \RuntimeException si el envío falla
     */
    public static function send(string $toEmail, string $toName, string $subject, string $template, array $data = []): void
    {
        $data += ['appName' => config('app.name'), 'subject' => $subject];
        $html = View::render('emails/' . $template, $data, 'emails/layout');
        $text = trim(html_entity_decode(strip_tags(preg_replace('/<(br|\/p|\/h\d|\/tr)>/i', "\n", $html) ?? ''), ENT_QUOTES, 'UTF-8'));
        $text = preg_replace("/\n\s*\n+/", "\n\n", $text) ?? $text;

        $cfg = config('mail');
        if (($cfg['driver'] ?? 'log') !== 'smtp') {
            self::log($toEmail, $subject, $text);
            return;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $cfg['host'];
            $mail->Port = (int) $cfg['port'];
            $mail->SMTPAuth = $cfg['username'] !== '';
            $mail->Username = $cfg['username'];
            $mail->Password = $cfg['password'];
            $mail->SMTPSecure = match ($cfg['encryption']) {
                'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
                'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
                default => '',
            };
            $mail->SMTPAutoTLS = $cfg['encryption'] !== 'none';
            $mail->SMTPDebug = SMTP::DEBUG_OFF;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Timeout = 15;

            $mail->setFrom($cfg['from_address'], $cfg['from_name']);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;
            $mail->send();
        } catch (MailException $e) {
            throw new \RuntimeException('No se pudo enviar el correo: ' . $mail->ErrorInfo, 0, $e);
        }
    }

    private static function log(string $to, string $subject, string $body): void
    {
        $dir = storage_path('logs');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $entry = sprintf(
            "==== %s ====\nPara: %s\nAsunto: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body
        );
        file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
