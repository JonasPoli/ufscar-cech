<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Corrige o nome gravado do departamento (`researchers.department`, que vem da planilha do CECH e não do Lattes) de três
 * códigos, conforme a revisão do prof. Roniberto (change `corrige-nomes-siglas-departamentos`):
 * - IFD: "Departamento de Metodologia de Ensino / Formação Docente" → "Departamento Interdisciplinar de Formação Docente";
 * - TPP: "Departamento de Teoria e Prática Pedagógica" → "Departamento de Teorias e Práticas Pedagógicas";
 * - CA: "Departamento de Ciências Ambientais" → "Colégio de Aplicação da UFSCar".
 *
 * Só muda a coluna `department`, sem tocar no código gravado. Os literais ficam aqui, sem depender de `CechDepartments`,
 * que pode mudar depois. A migration pode rodar de novo sem efeito. O down() devolve os nomes antigos aos três códigos.
 */
final class Version20261127120000 extends AbstractMigration
{
    /** código gravado => [nome oficial, grafias de código equivalentes, nomes antigos, nome antigo restaurado no down] */
    private const CORRECOES = [
        'IFD' => [
            'Departamento Interdisciplinar de Formação Docente',
            ['IFD', 'DIFD', 'DME', 'DMTE'],
            ['Departamento de Metodologia de Ensino / Formação Docente', 'Departamento de Metodologia de Ensino', 'Departamento de Metodologia e Teoria da Educação'],
            'Departamento de Metodologia de Ensino / Formação Docente',
        ],
        'TPP' => [
            'Departamento de Teorias e Práticas Pedagógicas',
            ['TPP', 'DTPP', 'DTE'],
            ['Departamento de Teoria e Prática Pedagógica', 'Departamento de Teoria e Prática da Educação'],
            'Departamento de Teoria e Prática Pedagógica',
        ],
        'CA' => [
            'Colégio de Aplicação da UFSCar',
            ['CA', 'DCA', 'DCAm', 'CAp'],
            ['Departamento de Ciências Ambientais'],
            'Departamento de Ciências Ambientais',
        ],
    ];

    public function getDescription(): string
    {
        return 'Corrige o nome gravado dos departamentos IFD, TPP e CA (nomes oficiais do CECH)';
    }

    public function up(Schema $schema): void
    {
        foreach (self::CORRECOES as [$nome, $codigos, $nomesAntigos]) {
            $this->addSql(
                sprintf(
                    'UPDATE researchers SET department = ? WHERE department_code IN (%s) OR ((department_code IS NULL OR department_code = \'\') AND department IN (%s))',
                    implode(', ', array_fill(0, count($codigos), '?')),
                    implode(', ', array_fill(0, count($nomesAntigos), '?'))
                ),
                [$nome, ...$codigos, ...$nomesAntigos]
            );
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::CORRECOES as $codigo => [$nome, , , $nomeAntigo]) {
            $this->addSql('UPDATE researchers SET department = ? WHERE department_code = ? AND department = ?', [$nomeAntigo, $codigo, $nome]);
        }
    }
}
