<?php

/**
 * Envio de e-mail (usado na recuperação de palavra-passe — passo 4 do Módulo 02).
 *
 * driver:
 *   'log'  → NÃO envia: grava o e-mail (com a ligação de recuperação) em storage/logs/mail.log.
 *            Ideal para desenvolvimento e testes. É o valor por omissão.
 *   'smtp' → envia por SMTP real (produção). Preencher o bloco 'smtp'.
 *
 * Em produção, definir as credenciais por variáveis de ambiente em vez de as escrever aqui.
 */
return [
    'driver'       => getenv('MAIL_DRIVER') ?: 'log',
    'from_address' => getenv('MAIL_FROM_ADDRESS') ?: 'nao-responder@nteka.co.ao',
    'from_name'    => getenv('MAIL_FROM_NAME') ?: "N'teka Prime Solution",

    'smtp' => [
        'host'       => getenv('MAIL_HOST') ?: 'smtp.exemplo.com',
        'port'       => (int) (getenv('MAIL_PORT') ?: 587),
        'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls', // 'tls' (STARTTLS, porta 587), 'ssl' (porta 465) ou '' (sem cifra, só para testes locais)
        'username'   => getenv('MAIL_USERNAME') ?: '',
        'password'   => getenv('MAIL_PASSWORD') ?: '',
        'timeout'    => 15,
    ],
];
