<?php
// Controller de Pessoas: recebe requisições HTTP e delega ao Model Pessoa

require_once __DIR__ . '/../model/Locador.php';
require_once __DIR__ . '/../model/Locatario.php';

class PessoaController
{
    public function __construct(private PDO $pdo) {}

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $lista = Pessoa::listarTodos($this->pdo);
            echo json_encode(array_map(fn(Pessoa $p) => $p->toArray(), $lista));
            return;
        }

        if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
            $pessoa = Pessoa::criarDeArray($dados + ['id' => $id]);
            $pessoa->salvar($this->pdo);
            echo json_encode([
                'mensagem' => $metodo === 'POST'
                    ? 'Pessoa cadastrada com sucesso!'
                    : 'Pessoa atualizada com sucesso!',
            ]);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            Pessoa::excluir($this->pdo, $id);
            echo json_encode(['mensagem' => 'Pessoa removida!']);
        }
    }
}
