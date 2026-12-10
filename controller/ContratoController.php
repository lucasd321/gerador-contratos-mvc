<?php
// Controller de Contratos: coordena os Models (Contrato, Pessoa, Imovel e Clausula)

require_once __DIR__ . '/../model/Contrato.php';

class ContratoController
{
    public function __construct(private PDO $pdo) {}

    public function processar(string $metodo, array $dados, ?int $id, ?string $acao = null): void
    {
        if ($metodo === 'GET') {
            $lista = Contrato::listarTodos($this->pdo);
            echo json_encode(array_map(fn(Contrato $c) => $c->toArray(), $lista));
            return;
        }

        if ($metodo === 'PUT' && $id && $acao) {
            $this->executarAcao($id, $acao, $dados);
            return;
        }

        if ($metodo === 'POST' || ($metodo === 'PUT' && $id)) {
            $locador   = Pessoa::buscarPorId($this->pdo, (int)($dados['locador_id'] ?? 0));
            $locatario = Pessoa::buscarPorId($this->pdo, (int)($dados['locatario_id'] ?? 0));
            $imovel    = Imovel::buscarPorId($this->pdo, (int)($dados['imovel_id'] ?? 0));

            if (!$locador instanceof Locador || !$locatario instanceof Locatario || !$imovel instanceof Imovel) {
                http_response_code(400);
                echo json_encode(['erro' => 'Locador, locatário ou imóvel inválido!']);
                return;
            }

            $statusForm = $dados['status'] ?? 'Rascunho';
            $contrato = new Contrato(
                $id, $locador, $locatario, $imovel,
                $statusForm, $dados['modalidade_assinatura'] ?? 'Eletrônica', $dados['clausulas_adaptadas'] ?? ''
            );

            if (!$contrato->verificarCadastro()) {
                http_response_code(400);
                echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
                return;
            }

            $contrato->aplicarClausulas(Clausula::listarTodos($this->pdo));
            if ($metodo === 'PUT') {
                $contrato->setStatus($statusForm); // Na edição manual, mantém o status escolhido
            }

            $contrato->salvar($this->pdo);
            echo json_encode([
                'mensagem' => $metodo === 'POST'
                    ? 'Contrato gerado e salvo com sucesso!'
                    : 'Contrato atualizado com sucesso!',
            ]);
            return;
        }

        if ($metodo === 'DELETE' && $id) {
            Contrato::excluir($this->pdo, $id);
            echo json_encode(['mensagem' => 'Contrato excluído!']);
        }
    }

    private function executarAcao(int $id, string $acao, array $dados): void
    {
        $contrato = Contrato::buscarPorId($this->pdo, $id);
        if (!$contrato) {
            http_response_code(404);
            echo json_encode(['erro' => 'Contrato não encontrado.']);
            return;
        }

        if (!$contrato->verificarCadastro()) {
            http_response_code(400);
            echo json_encode(['erro' => 'Bloqueado: A ficha cadastral do locatário ainda não foi aprovada!']);
            return;
        }

        $msg = 'Contrato atualizado!';
        if ($acao === 'revisar') {
            $contrato->aplicarClausulas(Clausula::listarTodos($this->pdo));
            $contrato->revisarContrato();
        } elseif ($acao === 'gerarPDF') {
            $contrato->gerarPDF();
            $msg = 'Status atualizado para PDF gerado!';
        } elseif ($acao === 'assinar') {
            $contrato->assinar($dados['modalidade_assinatura'] ?? null);
            $msg = 'Contrato encaminhado ao Serviço de Assinatura Eletrônica! Status atualizado.';
        } else {
            http_response_code(400);
            echo json_encode(['erro' => 'Ação inválida.']);
            return;
        }

        $contrato->salvar($this->pdo);
        echo json_encode(['mensagem' => $msg, 'contrato' => $contrato->toArray()]);
    }
}
