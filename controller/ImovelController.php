<?php
// Controller de Imóveis: recebe requisições HTTP e delega ao Model Imovel

require_once __DIR__ . '/../model/Imovel.php';

class ImovelController
{
    public function __construct(private PDO $pdo) {}

    public function processar(string $metodo, array $dados, ?int $id): void
    {
        if ($metodo === 'GET') {
            $lista = Imovel::listarTodos($this->pdo);
            echo json_encode(array_map(fn(Imovel $i) => $i->toArray(), $lista));
            return;
        }

        if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
            $imovel = new Imovel($id, $dados['endereco'], $dados['finalidade'], (float)$dados['valor_aluguel']);
            $imovel->salvar($this->pdo);
            echo json_encode([
                'mensagem' => $metodo === 'POST'
                    ? 'Imóvel cadastrado com sucesso!'
                    : 'Imóvel atualizado com sucesso!',
            ]);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            Imovel::excluir($this->pdo, $id);
            echo json_encode(['mensagem' => 'Imóvel removido!']);
        }
    }
}
