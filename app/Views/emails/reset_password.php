<?php /** @var string $name */ /** @var string $link */ /** @var int $minutes */ ?>
<p>Hola <b><?= e($name) ?></b>,</p>
<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta. Da clic en el botón para crear una nueva:</p>
<p style="text-align:center;margin:28px 0">
    <a href="<?= e($link) ?>" style="background:#2f6fed;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:bold">Restablecer contraseña</a>
</p>
<p>El enlace es válido durante <b><?= (int) $minutes ?> minutos</b> y solo puede usarse una vez.</p>
<p>Si el botón no funciona, copia esta dirección en tu navegador:<br><span style="color:#2f6fed;word-break:break-all"><?= e($link) ?></span></p>
<p>Si no solicitaste este cambio, ignora este mensaje: tu contraseña seguirá siendo la misma.</p>
