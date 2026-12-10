<?php
// Controller da página inicial: garante o banco ativo e entrega a View principal

require_once __DIR__ . '/../config/Conexao.php';

class HomeController
{
    public function exibir(): void
    {
        try {
            Conexao::obterConexao();
        } catch (PDOException $e) {
            die(
                '<h2>Erro ao conectar ao MySQL</h2>'
                . '<p>Verifique se o MySQL do XAMPP está ligado.<br>Detalhes: '
                . htmlspecialchars($e->getMessage())
                . '</p>'
            );
        }

        readfile(__DIR__ . '/../view/principal.html');
    }
}
