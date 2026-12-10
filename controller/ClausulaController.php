<?php
// Controller de Cláusulas: recebe requisições HTTP e delega ao Model Clausula

require_once __DIR__ . '/../model/Clausula.php';

class ClausulaController
{
    public function __construct(private PDO $pdo) {}

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $lista = Clausula::listarTodos($this->pdo);
            echo json_encode(array_map(fn(Clausula $c) => $c->toArray(), $lista));
            return;
        }

        if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
            $clausula = new Clausula($id, $dados['titulo'], $dados['texto'], $dados['tipo']);
            $clausula->salvar($this->pdo);
            echo json_encode([
                'mensagem' => $metodo === 'POST'
                    ? 'Cláusula cadastrada com sucesso!'
                    : 'Cláusula atualizada!',
            ]);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            Clausula::excluir($this->pdo, $id);
            echo json_encode(['mensagem' => 'Cláusula removida!']);
        }
    }
}
