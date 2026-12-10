<?php
// Abre uma única conexão com o MySQL (padrão Singleton) e cria banco/tabelas no primeiro acesso

class Conexao
{
    private const HOST    = 'localhost';
    private const USUARIO = 'root';
    private const SENHA   = '';
    private const BANCO   = 'bd_contratos';

    private static ?PDO $instancia = null;

    // Construtor privado para impedir new Conexao() fora desta classe
    private function __construct() {}

    public static function obterConexao(): PDO
    {
        if (self::$instancia instanceof PDO) {
            return self::$instancia;
        }

        $pdo = new PDO(
            'mysql:host=' . self::HOST . ';charset=utf8mb4',
            self::USUARIO,
            self::SENHA,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $banco = self::BANCO;
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$banco}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$banco}`");

        self::criarTabelas($pdo);
        self::inserirDadosIniciais($pdo);

        self::$instancia = $pdo;
        return self::$instancia;
    }

    private static function criarTabelas(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pessoa (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nome VARCHAR(120) NOT NULL,
                documento VARCHAR(20) NOT NULL,
                papel ENUM('LOCADOR', 'LOCATARIO') NOT NULL,
                ficha_aprovada TINYINT(1) DEFAULT 0
            );

            CREATE TABLE IF NOT EXISTS imovel (
                id INT AUTO_INCREMENT PRIMARY KEY,
                endereco VARCHAR(200) NOT NULL,
                finalidade ENUM('Residencial', 'Comercial') NOT NULL,
                valor_aluguel DECIMAL(10,2) NOT NULL
            );

            CREATE TABLE IF NOT EXISTS clausula (
                id INT AUTO_INCREMENT PRIMARY KEY,
                titulo VARCHAR(120) NOT NULL,
                texto TEXT NOT NULL,
                tipo ENUM('Geral', 'Residencial', 'Comercial') NOT NULL
            );

            CREATE TABLE IF NOT EXISTS contrato (
                id INT AUTO_INCREMENT PRIMARY KEY,
                locador_id INT NOT NULL,
                locatario_id INT NOT NULL,
                imovel_id INT NOT NULL,
                status VARCHAR(50) NOT NULL DEFAULT 'Rascunho',
                modalidade_assinatura ENUM('Física', 'Eletrônica') NOT NULL DEFAULT 'Eletrônica',
                clausulas_adaptadas TEXT,
                criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (locador_id) REFERENCES pessoa(id) ON DELETE RESTRICT,
                FOREIGN KEY (locatario_id) REFERENCES pessoa(id) ON DELETE RESTRICT,
                FOREIGN KEY (imovel_id) REFERENCES imovel(id) ON DELETE RESTRICT
            );

            CREATE TABLE IF NOT EXISTS contrato_clausula (
                contrato_id INT NOT NULL,
                clausula_id INT NOT NULL,
                PRIMARY KEY (contrato_id, clausula_id),
                FOREIGN KEY (contrato_id) REFERENCES contrato(id) ON DELETE CASCADE,
                FOREIGN KEY (clausula_id) REFERENCES clausula(id) ON DELETE CASCADE
            );
        ");
    }

    private static function inserirDadosIniciais(PDO $pdo): void
    {
        if ((int)$pdo->query("SELECT COUNT(*) FROM pessoa")->fetchColumn() > 0) {
            return;
        }

        $pdo->exec("
            INSERT INTO pessoa (nome, documento, papel, ficha_aprovada) VALUES
            ('Cícero Costa Amigo', '111.222.333-44', 'LOCADOR', 1),
            ('Dr Dr Wesley', '555.444.777-88', 'LOCATARIO', 1),
            ('Lucas Daniel', '999.888.777-66', 'LOCATARIO', 0);

            INSERT INTO imovel (endereco, finalidade, valor_aluguel) VALUES
            ('Rua Silvestre Moreira, 123 - Santa Terezinha, Patrocínio/MG', 'Residencial', 1500.00),
            ('Av. Rui Barbosa, 450 - Sala 02, Patrocínio/MG', 'Comercial', 3200.00);

            INSERT INTO clausula (titulo, texto, tipo) VALUES
            ('Valor e Vencimento', 'O pagamento do aluguel mensal deverá ser efetuado até o dia 05 (cinco) de cada mês subsequente ao vencido, sob pena de multa moratória de 10% e juros de 1% ao mês.', 'Geral'),
            ('Conservação e Entrega', 'O LOCATÁRIO compromete-se a zelar pela conservação do imóvel, devolvendo-o nas mesmas condições em que o recebeu, conforme termo de vistoria anexo.', 'Geral'),
            ('Destinação Residencial', 'O imóvel objeto deste contrato destina-se exclusivamente para fins residenciais e uso estritamente familiar, sendo vedada a sublocação ou uso comercial sem autorização expressa.', 'Residencial'),
            ('Destinação Comercial e Alvará', 'O imóvel destina-se exclusivamente ao exercício de atividades comerciais lícitas, sendo de inteira responsabilidade do LOCATÁRIO a obtenção de alvarás, licenças sanitárias e vistorias junto aos órgãos públicos.', 'Comercial');

            INSERT INTO contrato (locador_id, locatario_id, imovel_id, status, modalidade_assinatura, clausulas_adaptadas) VALUES
            (1, 2, 1, 'Aguardando assinatura eletrônica', 'Eletrônica', 'Permitido animal de estimação de pequeno porte no imóvel.');

            INSERT INTO contrato_clausula (contrato_id, clausula_id) VALUES
            (1, 1), (1, 2), (1, 3);
        ");
    }
}
