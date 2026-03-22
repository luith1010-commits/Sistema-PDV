<?php
// Carrega variáveis de ambiente do .env
function loadEnv($filePath)
{
    if (!is_readable($filePath)) {
        die('Arquivo .env não encontrado. Copie .env.example para .env e configure suas credenciais.');
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) continue;
        if (strpos($line, '=') === false) continue;

        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        putenv("$key=$value");
    }
}

// Carrega .env
loadEnv(__DIR__ . '/../.env');

// Configurações do banco de dados
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASSWORD = getenv('DB_PASSWORD') ?: '';
$DB_NAME = getenv('DB_NAME') ?: 'cell_pdv';

// Cria conexão
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASSWORD, $DB_NAME);

// Verifica conexão
if ($conn->connect_error) {
    die('Erro de conexão: ' . $conn->connect_error);
}

// Define charset para UTF-8
$conn->set_charset("utf8mb4");

// Define timezone
date_default_timezone_set(getenv('TIMEZONE') ?: 'America/Sao_Paulo');
