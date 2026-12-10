<?php
// Model Locador: herda id, nome, documento e persistência da classe Pessoa

require_once __DIR__ . '/Pessoa.php';

class Locador extends Pessoa
{
    public function getPapel(): string
    {
        return 'LOCADOR';
    }

    public function toArray(): array
    {
        return parent::toArray() + ['ficha_aprovada' => 1];
    }
}
