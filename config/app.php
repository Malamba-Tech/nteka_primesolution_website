<?php

return [
    'name'         => "N'teka Prime Solution",
    'env'          => getenv('APP_ENV') ?: 'local',
    'debug'        => (getenv('APP_DEBUG') ?: 'true') === 'true', // false em produção
    // Subpasta onde o projecto corre. Ex.: '/nteka-prime' em http://localhost/nteka-prime
    // Deixar '' quando o domínio aponta directamente para a pasta public/.
    'base_path'    => getenv('APP_BASE_PATH') ?: '' ,
    
    'timezone'     => 'Africa/Luanda',
    'session_name' => 'nteka_session',
    'per_page'     => 15,
    'url' => getenv('APP_URL') ?: 'http://localhost/nteka-prime',   
];
