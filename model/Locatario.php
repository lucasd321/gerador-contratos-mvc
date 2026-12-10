<?php
// Model Locatario: herda de Pessoa e adiciona controle da ficha cadastral aprovada

require_once __DIR__ . '/Pessoa.php';

class Locatario extends Pessoa
{
    public function __construct(
        ?int $id,
        string $nome,
        string $documento,
        private bool $fichaAprovada = false
    ) {
        parent::__construct($id, $nome, $documento);
    }

    public function isFichaAprovada(): bool { return $this->fichaAprovada; }
    public function getPapel(): string { return 'LOCATARIO'; }

    public function toArray(): array
    {
        return parent::toArray() + [
            'ficha_aprovada' => $this->fichaAprovada ? 1 : 0,
        ];
    }
}
