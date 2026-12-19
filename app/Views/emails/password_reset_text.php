<?php /** @var string $name @var string $link @var int $minutes */ ?>
Olá, <?= $name ?>.

Recebemos um pedido para definir uma nova palavra-passe para a sua conta em <?= config('app.name') ?>.

Abra esta ligação para continuar:
<?= $link ?>


A ligação é válida durante <?= (int) $minutes ?> minutos e só pode ser utilizada uma vez.

Se não fez este pedido, ignore este e-mail: a sua palavra-passe não será alterada.
Não partilhe esta ligação com ninguém.
