<?php
// Model Contrato: reúne Locador, Locatario, Imovel, Clausulas, regras de negócio e acesso ao banco

require_once __DIR__ . '/Locador.php';
require_once __DIR__ . '/Locatario.php';
require_once __DIR__ . '/Imovel.php';
require_once __DIR__ . '/Clausula.php';

class Contrato
{
    public function __construct(
        private ?int $id,
        private Locador $locador,
        private Locatario $locatario,
        private Imovel $imovel,
        private string $status = 'Rascunho',
        private string $modalidadeAssinatura = 'Eletrônica',
        private string $clausulasAdaptadas = '',
        private array $clausulas = []
    ) {}

    // verifica se o locatário tem ficha cadastral aprovada
    public function verificarCadastro(): bool
    {
        return $this->locatario->isFichaAprovada();
    }

    // Filtra e associa as cláusulas Gerais + as compatíveis com a finalidade do imóvel
    public function aplicarClausulas(array $todasClausulas = []): void
    {
        $finalidade = $this->imovel->getFinalidade();
        $this->clausulas = array_values(array_filter(
            $todasClausulas,
            fn(Clausula $c) => $c->getTipo() === 'Geral' || $c->getTipo() === $finalidade
        ));

        if ($this->status === 'Rascunho' || $this->status === '') {
            $this->status = 'Cláusulas aplicadas';
        }
    }

    // muda para "Em revisão" quando o contrato está nas etapas iniciais
    public function revisarContrato(): void
    {
        if (in_array($this->status, ['Rascunho', 'Cláusulas aplicadas'], true)) {
            $this->status = 'Em revisão';
        }
    }

    // Atualiza o status ao gerar o PDF / impressão
    public function gerarPDF(): void
    {
        $this->status = 'PDF gerado';
    }

    // Define modalidade e status de aguardando assinatura
    public function assinar(?string $modalidade = null): void
    {
        if ($modalidade) {
            $this->modalidadeAssinatura = $modalidade;
        }

        $this->status = ($this->modalidadeAssinatura === 'Eletrônica')
            ? 'Aguardando assinatura eletrônica'
            : 'Aguardando assinatura física';
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getModalidadeAssinatura(): string { return $this->modalidadeAssinatura; }
    public function getClausulasAdaptadas(): string { return $this->clausulasAdaptadas; }
    public function getLocador(): Locador { return $this->locador; }
    public function getLocatario(): Locatario { return $this->locatario; }
    public function getImovel(): Imovel { return $this->imovel; }
    public function getClausulas(): array { return $this->clausulas; }

    public function toArray(): array
    {
        return [
            'id'                    => $this->id,
            'locador_id'            => $this->locador->getId(),
            'locatario_id'          => $this->locatario->getId(),
            'imovel_id'             => $this->imovel->getId(),
            'status'                => $this->status,
            'modalidade_assinatura' => $this->modalidadeAssinatura,
            'clausulas_adaptadas'   => $this->clausulasAdaptadas,
            'locador_nome'          => $this->locador->getNome(),
            'locador_doc'           => $this->locador->getDocumento(),
            'locatario_nome'        => $this->locatario->getNome(),
            'locatario_doc'         => $this->locatario->getDocumento(),
            'ficha_aprovada'        => $this->locatario->isFichaAprovada() ? 1 : 0,
            'imovel_endereco'       => $this->imovel->getEndereco(),
            'imovel_finalidade'     => $this->imovel->getFinalidade(),
            'valor_aluguel'         => $this->imovel->getValorAluguel(),
            'clausulas'             => array_map(fn(Clausula $c) => $c->toArray(), $this->clausulas),
        ];
    }

    // Consultas e persistência no banco (camada Model do MVC)
    public static function listarTodos(PDO $pdo): array
    {
        return self::consultar($pdo, null);
    }

    public static function buscarPorId(PDO $pdo, int $id): ?Contrato
    {
        $lista = self::consultar($pdo, $id);
        return $lista[0] ?? null;
    }

    public function salvar(PDO $pdo): void
    {
        if ($this->id === null) {
            $st = $pdo->prepare(
                "INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $st->execute([
                $this->locador->getId(), $this->locatario->getId(), $this->imovel->getId(),
                $this->status, $this->modalidadeAssinatura, $this->clausulasAdaptadas
            ]);
            $this->id = (int)$pdo->lastInsertId();
        } else {
            $st = $pdo->prepare(
                "UPDATE contrato SET locador_id = ?, locatario_id = ?, imovel_id = ?, status = ?, modalidade_assinatura = ?, clausulas_adaptadas = ?
                 WHERE id = ?"
            );
            $st->execute([
                $this->locador->getId(), $this->locatario->getId(), $this->imovel->getId(),
                $this->status, $this->modalidadeAssinatura, $this->clausulasAdaptadas, $this->id
            ]);
        }

        $this->sincronizarClausulas($pdo);
    }

    public static function excluir(PDO $pdo, int $id): void
    {
        $pdo->prepare("DELETE FROM contrato WHERE id = ?")->execute([$id]);
    }

    private function sincronizarClausulas(PDO $pdo): void
    {
        $pdo->prepare("DELETE FROM contrato_clausula WHERE contrato_id = ?")->execute([$this->id]);

        $st = $pdo->prepare("INSERT IGNORE INTO contrato_clausula (contrato_id, clausula_id) VALUES (?, ?)");
        foreach ($this->clausulas as $clausula) {
            if ($clausula->getId() !== null) {
                $st->execute([$this->id, $clausula->getId()]);
            }
        }
    }

    private static function consultar(PDO $pdo, ?int $id): array
    {
        $sql = "SELECT c.*,
                       loc.nome AS locador_nome, loc.documento AS locador_doc,
                       inq.nome AS locatario_nome, inq.documento AS locatario_doc, inq.ficha_aprovada,
                       i.endereco AS imovel_endereco, i.finalidade AS imovel_finalidade, i.valor_aluguel
                FROM contrato c
                JOIN pessoa loc ON c.locador_id = loc.id
                JOIN pessoa inq ON c.locatario_id = inq.id
                JOIN imovel i   ON c.imovel_id = i.id";

        if ($id !== null) {
            $st = $pdo->prepare($sql . " WHERE c.id = ?");
            $st->execute([$id]);
            $linhas = $st->fetchAll();
        } else {
            $linhas = $pdo->query($sql . " ORDER BY c.id DESC")->fetchAll();
        }

        $todasClausulas = null;
        $contratos = [];

        foreach ($linhas as $l) {
            $locador   = new Locador((int)$l['locador_id'], $l['locador_nome'], $l['locador_doc']);
            $locatario = new Locatario((int)$l['locatario_id'], $l['locatario_nome'], $l['locatario_doc'], (int)$l['ficha_aprovada'] === 1);
            $imovel    = new Imovel((int)$l['imovel_id'], $l['imovel_endereco'], $l['imovel_finalidade'], (float)$l['valor_aluguel']);
            $clausulas = Clausula::listarPorContrato($pdo, (int)$l['id']);

            $contrato = new self(
                (int)$l['id'], $locador, $locatario, $imovel,
                $l['status'], $l['modalidade_assinatura'], $l['clausulas_adaptadas'] ?? '', $clausulas
            );

            if (empty($clausulas)) {
                $todasClausulas ??= Clausula::listarTodos($pdo);
                $statusAtual = $contrato->getStatus();
                $contrato->aplicarClausulas($todasClausulas);
                $contrato->setStatus($statusAtual);
            }

            $contratos[] = $contrato;
        }

        return $contratos;
    }
}
