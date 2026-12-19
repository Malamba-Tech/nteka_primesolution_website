<?php /** @var string $name @var string $link @var int $minutes */ ?>
<!doctype html>
<html lang="pt">
<body style="margin:0;padding:24px;background:#f3f5f7;font-family:Arial,Helvetica,sans-serif;color:#1c2733;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #dfe4ea;border-radius:8px;">
    <tr><td style="padding:28px;">
      <p style="margin:0 0 4px;font-size:13px;color:#5b6b7a;"><?= e(config('app.name')) ?></p>
      <h1 style="margin:0 0 16px;font-size:20px;">Recuperação de palavra-passe</h1>
      <p style="margin:0 0 12px;">Olá, <?= e($name) ?>.</p>
      <p style="margin:0 0 20px;line-height:1.5;">Recebemos um pedido para definir uma nova palavra-passe para a sua conta. Clique no botão para continuar:</p>
      <p style="margin:0 0 20px;"><a href="<?= e($link) ?>" style="display:inline-block;padding:12px 20px;background:#1f7a6d;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">Definir nova palavra-passe</a></p>
      <p style="margin:0 0 8px;font-size:13px;color:#5b6b7a;line-height:1.5;">Se o botão não funcionar, copie e cole esta ligação no navegador:</p>
      <p style="margin:0 0 20px;font-size:13px;word-break:break-all;"><a href="<?= e($link) ?>"><?= e($link) ?></a></p>
      <p style="margin:0 0 8px;font-size:13px;color:#5b6b7a;line-height:1.5;">A ligação é válida durante <?= (int) $minutes ?> minutos e só pode ser utilizada uma vez.</p>
      <p style="margin:0;font-size:13px;color:#5b6b7a;line-height:1.5;">Se não fez este pedido, ignore este e-mail: a sua palavra-passe não será alterada. Não partilhe esta ligação com ninguém.</p>
    </td></tr>
  </table>
</body>
</html>
