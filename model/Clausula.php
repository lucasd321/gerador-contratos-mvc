<?php
// Model Clausula: representa uma cláusula padrão e faz o CRUD na tabela clausula

class Clausula
{
    public function __construct(
        private ?int $id,
        private string $titulo,
        private string $texto,
        private string $tipo
    ) {}

    public function getId(): ?int { return $this->id; }
    public function getTitulo(): string { return $this->titulo; }
    public function getTexto(): string { return $this->texto; }
    public function getTipo(): string { return $this->tipo; }

    public function toArray(): array
    {
        return [
            'id'     => $this->id,
            'titulo' => $this->titulo,
            'texto'  => $this->texto,
            'tipo'   => $this->tipo,
        ];
    }

    public static function listarTodos(PDO $pdo): array
    {
        $linhas = $pdo->query("SELECT * FROM clausula ORDER BY tipo, id")->fetchAll();
        return array_map(
            fn($l) => new self((int)$l['id'], $l['titulo'], $l['texto'], $l['tipo']),
            $linhas
        );
    }

    public static function listarPorContrato(PDO $pdo, int $contratoId): array
    {
        $st = $pdo->prepare(
            "SELECT cl.* FROM clausula cl
             JOIN contrato_clausula cc ON cc.clausula_id = cl.id
             WHERE cc.contrato_id = ? ORDER BY cl.tipo, cl.id"
        );
        $st->execute([$contratoId]);
        return array_map(
            fn($l) => new self((int)$l['id'], $l['titulo'], $l['texto'], $l['tipo']),
            $st->fetchAll()
        );
    }

    public function salvar(PDO $pdo): void
    {
        if ($this->id === null) {
            $st = $pdo->prepare("INSERT INTO clausula (titulo, texto, tipo) VALUES (?, ?, ?)");
            $st->execute([$this->titulo, $this->texto, $this->tipo]);
            $this->id = (int)$pdo->lastInsertId();
            return;
        }

        $st = $pdo->prepare("UPDATE clausula SET titulo = ?, texto = ?, tipo = ? WHERE id = ?");
        $st->execute([$this->titulo, $this->texto, $this->tipo, $this->id]);
    }

    public static function excluir(PDO $pdo, int $id): void
    {
        $pdo->prepare("DELETE FROM clausula WHERE id = ?")->execute([$id]);
    }
}
