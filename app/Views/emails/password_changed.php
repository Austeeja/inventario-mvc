<?php /** @var string $name */ /** @var string $date */ /** @var string $ip */ /** @var string $link */ ?>
<p>Hola <b><?= e($name) ?></b>,</p>
<p>Te confirmamos que la contraseña de tu cuenta se cambió el <b><?= e($date) ?></b> (IP: <?= e($ip) ?>).</p>
<p>Por seguridad, se cerraron las sesiones "recordadas" en otros dispositivos.</p>
<p>Si <b>no</b> fuiste tú, restablece tu contraseña de inmediato desde <a href="<?= e($link) ?>">este enlace</a> y avisa al administrador.</p>
