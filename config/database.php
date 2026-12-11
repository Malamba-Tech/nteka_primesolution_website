<?php

return [
    'host'      => getenv('DB_HOST') ?: '127.0.0.1',
    'port'      => (int) (getenv('DB_PORT') ?: 3306),
    'database'  => getenv('DB_NAME') ?: 'nteka_prime',
    'username'  => getenv('DB_USER') ?: 'root',
    'password'  => getenv('DB_PASS') ?: '',
    'charset'   => 'utf8mb4',
    'timezone'  => '+01:00', // Hora de Luanda (WAT), usada por CURRENT_TIMESTAMP
];
