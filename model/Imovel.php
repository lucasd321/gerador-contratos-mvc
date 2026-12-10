<?php
// Model Imovel: representa o imóvel alugado e faz o CRUD na tabela imovel

class Imovel
{
    public function __construct(
        private ?int $id,
        private string $endereco,
        private string $finalidade,
        private float $valorAluguel
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getEndereco(): string { return $this->endereco; }
    public function getFinalidade(): string { return $this->finalidade; }
    public function getValorAluguel(): float { return $this->valorAluguel; }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'endereco'      => $this->endereco,
            'finalidade'    => $this->finalidade,
            'valor_aluguel' => $this->valorAluguel,
        ];
    }

    public static function listarTodos(PDO $pdo): array
    {
        $linhas = $pdo->query("SELECT * FROM imovel ORDER BY id DESC")->fetchAll();
        return array_map(
            fn($l) => new self((int)$l['id'], $l['endereco'], $l['finalidade'], (float)$l['valor_aluguel']),
            $linhas
        );
    }

    public static function buscarPorId(PDO $pdo, int $id): ?Imovel
    {
        $st = $pdo->prepare("SELECT * FROM imovel WHERE id = ?");
        $st->execute([$id]);
        $l = $st->fetch();
        return $l ? new self((int)$l['id'], $l['endereco'], $l['finalidade'], (float)$l['valor_aluguel']) : null;
    }

    public function salvar(PDO $pdo): void
    {
        if ($this->id === null) {
            $st = $pdo->prepare("INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES (?, ?, ?)");
            $st->execute([$this->endereco, $this->finalidade, $this->valorAluguel]);
            $this->id = (int)$pdo->lastInsertId();
            return;
        }

        $st = $pdo->prepare("UPDATE imovel SET endereco = ?, finalidade = ?, valor_aluguel = ? WHERE id = ?");
        $st->execute([$this->endereco, $this->finalidade, $this->valorAluguel, $this->id]);
    }

    public static function excluir(PDO $pdo, int $id): void
    {
        $pdo->prepare("DELETE FROM imovel WHERE id = ?")->execute([$id]);
    }
}
