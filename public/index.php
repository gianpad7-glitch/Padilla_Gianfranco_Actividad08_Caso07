<?php
declare(strict_types=1);
use Taller\Controlador;
use Taller\RepositorioPDO;

require __DIR__.'/../vendor/autoload.php';
$config = require is_file(__DIR__.'/../config/local.php') ? __DIR__.'/../config/local.php' : __DIR__.'/../config/ejemplo.php';
try {
    $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4";
    $pdo = new PDO($dsn,$config['user'],$config['password'],[
        PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    ]);
    (new Controlador(new RepositorioPDO($pdo)))->atender();
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Revisa la conexión local y la instalación de la base de pruebas.';
}
