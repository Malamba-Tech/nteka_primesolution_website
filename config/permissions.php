<?php

/**
 * Apresentação e regras das permissões.
 * Novos módulos (conteúdos, comercial...) acrescentam aqui o seu nome.
 */
return [
    // Nome apresentado de cada módulo (a ordem define a ordem na matriz)
    'modules' => [
        'users'         => 'Utilizadores',
        'roles'         => 'Perfis',
        'permissions'   => 'Permissões',
        'activity'      => 'Histórico',
        'team'          => 'Equipa',
        'institutional' => 'Institucional',
    ],

    // Operações (a ordem define as colunas da matriz)
    'operations' => [
        'consultar'  => 'Consultar',
        'criar'      => 'Criar',
        'editar'     => 'Editar',
        'publicar'   => 'Publicar',
        'activar'    => 'Activar',
        'desactivar' => 'Desactivar',
    ],

    // O perfil de sistema (Administrador) mantém sempre TODAS as permissões destes módulos,
    // para que nunca fique ninguém impedido de gerir utilizadores, perfis e permissões.
    'protected_modules' => ['users', 'roles', 'permissions'],
];
