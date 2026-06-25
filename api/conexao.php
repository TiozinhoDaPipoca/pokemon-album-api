<?php

function getConexao() {
    $host = getenv('DB_HOST') ?: 'mariadb';
    $port = getenv('DB_PORT') ?: '3306';
    $dbname = getenv('DB_NAME') ?: 'pokemon_album';
    $user = getenv('DB_USER') ?: 'pokemon_user';
    $pass = getenv('DB_PASS') ?: 'pokemon123';
    $sslCa = getenv('DB_SSL_CA') ?: '';
    $sslCaContent = getenv('DB_SSL_CA_CONTENT') ?: '';

    // Se o conteudo do certificado veio via env var (caso do Render),
    // grava num arquivo temporario e usa esse caminho.
    if ($sslCaContent && !$sslCa) {
        $sslCa = '/tmp/aiven-ca.pem';
        if (!file_exists($sslCa)) {
            file_put_contents($sslCa, $sslCaContent);
        }
    }

    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ];

    if ($sslCa && file_exists($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['erro' => 'Falha na conexao com o banco', 'detalhes' => $e->getMessage()]);
        exit;
    }
}
