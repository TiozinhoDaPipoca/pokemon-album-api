<?php
require_once 'conexao.php';

header('Content-Type: application/json; charset=utf-8');

$metodo = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

$pdo = getConexao();

switch ($metodo) {
    case 'GET':
        if ($id) {
            buscarCarta($pdo, $id);
        } else {
            listarCartas($pdo);
        }
        break;

    case 'POST':
        criarCarta($pdo);
        break;

    case 'PUT':
        if ($id) {
            atualizarCarta($pdo, $id);
        } else {
            http_response_code(400);
            echo json_encode(['erro' => 'ID obrigatorio para atualizar']);
        }
        break;

    case 'DELETE':
        if ($id) {
            deletarCarta($pdo, $id);
        } else {
            http_response_code(400);
            echo json_encode(['erro' => 'ID obrigatorio para deletar']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['erro' => 'Metodo nao permitido']);
}


// GET (todos)

function listarCartas($pdo) {
    $sql = "SELECT id, numero_pokedex, nome, tipo, hp, imagem_url, quantidade FROM cartas ORDER BY numero_pokedex";
    $stmt = $pdo->query($sql);
    $cartas = $stmt->fetchAll();

    foreach ($cartas as &$c) {
        $c['id'] = (int)$c['id'];
        $c['numero_pokedex'] = (int)$c['numero_pokedex'];
        $c['hp'] = (int)$c['hp'];
        $c['quantidade'] = (int)$c['quantidade'];
    }

    echo json_encode($cartas);
}


// GET (por id)

function buscarCarta($pdo, $id) {
    $sql = "SELECT id, numero_pokedex, nome, tipo, hp, imagem_url, quantidade FROM cartas WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $carta = $stmt->fetch();

    if ($carta) {
        $carta['id'] = (int)$carta['id'];
        $carta['numero_pokedex'] = (int)$carta['numero_pokedex'];
        $carta['hp'] = (int)$carta['hp'];
        $carta['quantidade'] = (int)$carta['quantidade'];
        echo json_encode($carta);
    } else {
        http_response_code(404);
        echo json_encode(['erro' => 'Carta nao encontrada']);
    }
}


// POST

function criarCarta($pdo) {
    $dados = json_decode(file_get_contents('php://input'), true);

    if (!isset($dados['nome']) || !isset($dados['tipo']) || !isset($dados['hp']) || !isset($dados['numero_pokedex'])) {
        http_response_code(400);
        echo json_encode(['erro' => 'Campos obrigatorios: numero_pokedex, nome, tipo, hp']);
        return;
    }

    $sql = "INSERT INTO cartas (numero_pokedex, nome, tipo, hp, imagem_url, quantidade)
            VALUES (:numero_pokedex, :nome, :tipo, :hp, :imagem_url, :quantidade)";
    $stmt = $pdo->prepare($sql);

    $resultado = $stmt->execute([
        ':numero_pokedex' => $dados['numero_pokedex'],
        ':nome' => $dados['nome'],
        ':tipo' => $dados['tipo'],
        ':hp' => $dados['hp'],
        ':imagem_url' => $dados['imagem_url'] ?? '',
        ':quantidade' => $dados['quantidade'] ?? 0
    ]);

    if ($resultado) {
        http_response_code(201);
        echo json_encode(['mensagem' => 'Carta criada', 'id' => (int)$pdo->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao criar carta']);
    }
}


// PUT

function atualizarCarta($pdo, $id) {
    $dados = json_decode(file_get_contents('php://input'), true);

    if ($dados === null) {
        http_response_code(400);
        echo json_encode(['erro' => 'Corpo da requisicao invalido ou vazio']);
        return;
    }

    $somenteQuantidade = isset($dados['quantidade']) &&
        !isset($dados['nome']) && !isset($dados['tipo']) && !isset($dados['hp']);

    if ($somenteQuantidade) {
        $quantidade = max(0, intval($dados['quantidade']));

        $sql = "UPDATE cartas SET quantidade = :quantidade WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $resultado = $stmt->execute([':quantidade' => $quantidade, ':id' => $id]);

        if ($resultado) {
            echo json_encode(['mensagem' => 'Quantidade atualizada', 'quantidade' => $quantidade]);
        } else {
            http_response_code(500);
            echo json_encode(['erro' => 'Erro ao atualizar quantidade']);
        }
        return;
    }

    $sql = "UPDATE cartas SET nome = :nome, tipo = :tipo, hp = :hp, imagem_url = :imagem_url, quantidade = :quantidade WHERE id = :id";
    $stmt = $pdo->prepare($sql);

    $resultado = $stmt->execute([
        ':nome' => $dados['nome'],
        ':tipo' => $dados['tipo'],
        ':hp' => $dados['hp'],
        ':imagem_url' => $dados['imagem_url'] ?? '',
        ':quantidade' => isset($dados['quantidade']) ? max(0, intval($dados['quantidade'])) : 0,
        ':id' => $id
    ]);

    if ($resultado) {
        echo json_encode(['mensagem' => 'Carta atualizada']);
    } else {
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao atualizar carta']);
    }
}


// DELETE

function deletarCarta($pdo, $id) {
    $sql = "DELETE FROM cartas WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);

    echo json_encode(['mensagem' => 'Carta deletada']);
}
