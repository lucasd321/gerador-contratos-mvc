<?php
// Model abstrato base para Locador e Locatario (dados + acesso à tabela pessoa)

abstract class Pessoa
{
    public function __construct(
        private ?int $id,
        private string $nome,
        private string $documento
    ) {}

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }
    public function getNome(): string { return $this->nome; }
    public function getDocumento(): string { return $this->documento; }

    abstract public function getPapel(): string;

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'nome'      => $this->nome,
            'documento' => $this->documento,
            'papel'     => $this->getPapel(),
        ];
    }

    // Cria Locador ou Locatario a partir de um array (vindo do banco ou do formulário)
    public static function criarDeArray(array $dados): Pessoa
    {
        $id = isset($dados['id']) && $dados['id'] !== '' ? (int)$dados['id'] : null;

        if (($dados['papel'] ?? '') === 'LOCATARIO') {
            return new Locatario(
                $id,
                $dados['nome'],
                $dados['documento'],
                (int)($dados['ficha_aprovada'] ?? 0) === 1
            );
        }

        return new Locador($id, $dados['nome'], $dados['documento']);
    }

    public static function listarTodos(PDO $pdo): array
    {
        $linhas = $pdo->query("SELECT * FROM pessoa ORDER BY id DESC")->fetchAll();
        return array_map(fn($l) => self::criarDeArray($l), $linhas);
    }

    public static function buscarPorId(PDO $pdo, int $id): ?Pessoa
    {
        $st = $pdo->prepare("SELECT * FROM pessoa WHERE id = ?");
        $st->execute([$id]);
        $linha = $st->fetch();
        return $linha ? self::criarDeArray($linha) : null;
    }

    public function salvar(PDO $pdo): void
    {
        $ficha = ($this instanceof Locatario) ? ($this->isFichaAprovada() ? 1 : 0) : 1;

        if ($this->id === null) {
            $st = $pdo->prepare("INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES (?, ?, ?, ?)");
            $st->execute([$this->nome, $this->documento, $this->getPapel(), $ficha]);
            $this->id = (int)$pdo->lastInsertId();
            return;
        }

        $st = $pdo->prepare("UPDATE pessoa SET nome = ?, documento = ?, papel = ?, ficha_aprovada = ? WHERE id = ?");
        $st->execute([$this->nome, $this->documento, $this->getPapel(), $ficha, $this->id]);
    }

    public static function excluir(PDO $pdo, int $id): void
    {
        $pdo->prepare("DELETE FROM pessoa WHERE id = ?")->execute([$id]);
    }
}
