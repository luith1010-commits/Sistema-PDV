<?php
// Constantes da aplicação

// Nomes das tabelas
define('TABLE_USERS', 'users');
define('TABLE_RECEITAS', 'receitas');
define('TABLE_SERVICOS', 'servicos');
define('TABLE_ESTOQUE', 'estoque');
define('TABLE_CLIENTES', 'clientes');
define('TABLE_DESPESAS', 'despesas');

// Mensagens padrão
define('MSG_SUCCESS', 'Operação realizada com sucesso!');
define('MSG_ERROR', 'Erro ao processar a operação.');
define('MSG_INVALID_INPUT', 'Dados inválidos fornecidos.');
define('MSG_UNAUTHORIZED', 'Você não tem permissão para acessar este recurso.');
define('MSG_NOT_FOUND', 'Recurso não encontrado.');

// Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'normal');

// Status
define('STATUS_ACTIVE', 'ativo');
define('STATUS_INACTIVE', 'inativo');

// Diretorios
define('BASE_URL', 'http://localhost/sistema pdv/public_html/');
define('ROOT_PATH', __DIR__ . '/..');
