<?php /** @var string $content */ /** @var string $appName */ /** @var string $subject */ ?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title><?= e($subject) ?></title></head>
<body style="margin:0;padding:0;background:#f1f4f9;font-family:Arial,Helvetica,sans-serif;color:#222">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f4f9;padding:24px 0">
    <tr><td align="center">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden">
            <tr><td style="background:#14213d;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold"><?= e($appName) ?></td></tr>
            <tr><td style="padding:24px;font-size:14px;line-height:1.6"><?= $content ?></td></tr>
            <tr><td style="padding:14px 24px;background:#f7f8fb;color:#888;font-size:11px">Este es un mensaje automático, no respondas a este correo.</td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
