<?php
// Front Controller (ponto de entrada único do padrão MVC)
// Sem ?entidade= na URL -> exibe a tela principal (HomeController)
// Com ?entidade= na URL -> direciona para o Controller da entidade pedida (resposta JSON)

if (!isset($_GET['entidade'])) {
    require_once __DIR__ . '/controller/HomeController.php';
    (new HomeController())->exibir();
    exit;
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/Conexao.php';
require_once __DIR__ . '/controller/PessoaController.php';
require_once __DIR__ . '/controller/ImovelController.php';
require_once __DIR__ . '/controller/ClausulaController.php';
require_once __DIR__ . '/controller/ContratoController.php';

try {
    $pdo = Conexao::obterConexao();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro na conexão com o MySQL: ' . $e->getMessage()]);
    exit;
}

$entidade = $_GET['entidade'];
$acao     = $_GET['acao'] ?? null;
$id       = isset($_GET['id']) ? (int)$_GET['id'] : null;
$metodo   = $_SERVER['REQUEST_METHOD'];
$dados    = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($entidade) {
        case 'pessoas':
            (new PessoaController($pdo))->processar($metodo, $dados, $id);
            break;
        case 'imoveis':
            (new ImovelController($pdo))->processar($metodo, $dados, $id);
            break;
        case 'clausulas':
            (new ClausulaController($pdo))->processar($metodo, $dados, $id);
            break;
        case 'contratos':
            (new ContratoController($pdo))->processar($metodo, $dados, $id, $acao);
            break;
        default:
            http_response_code(404);
            echo json_encode(['erro' => 'Entidade inválida.']);
    }
} catch (PDOException $e) {
    http_response_code(400);
    echo json_encode(['erro' => 'Operação bloqueada (verifique vínculos existentes): ' . $e->getMessage()]);
}
