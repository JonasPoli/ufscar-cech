<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\StatisticsService;
use App\Tests\Service\Research\ResearchFixtures;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Rótulos de departamento dos gráficos dos Indicadores (Fig. 1, 16 e 17) pelo cadastro oficial (`CechDepartments`).
 *
 * Os dados ficam numa transação revertida no tearDown.
 */
class StatisticsDepartmentLabelsTest extends KernelTestCase
{
    use ResearchFixtures;

    private StatisticsService $stats;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->conn = static::getContainer()->get('doctrine.dbal.default_connection');
        $this->stats = static::getContainer()->get(StatisticsService::class);
        $this->t = $this->newToken();
        $this->conn->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->conn) && $this->conn->isTransactionActive()) {
            $this->conn->rollBack();
        }
        parent::tearDown();
    }

    public function testFig1AgrupaGrafiasEMostraSigla(): void
    {
        $this->insertResearcher("Pedro Psico {$this->t}", 'DPsi');

        $rows = array_column($this->stats->getFig1InstitutionalAffiliations(), null, 'deptCode');
        $this->assertArrayNotHasKey('DPsi', $rows);
        $this->assertSame('DPSi', $rows['PS']['deptSigla']);
        $this->assertSame('Departamento de Psicologia', $rows['PS']['deptName']);
    }

    public function testFig16RotulaPeloCadastro(): void
    {
        $ifd = $this->insertResearcher("Iris Formação {$this->t}", 'IFD');
        $ca = $this->insertResearcher("Caio Aplicação {$this->t}", 'CA');

        $byId = array_column($this->stats->getFig16AcademicTrajectoriesSankey()['trajectories'] ?? [], null, 'researcherId');
        $this->assertSame('Interdisciplinar de Formação Docente (DIFD)', $byId[$ifd]['deptName'] ?? null);
        $this->assertSame('Colégio de Aplicação', $byId[$ca]['deptName'] ?? null);
    }

    public function testFig17RotulaPeloCadastro(): void
    {
        $id = $this->insertResearcher("Tito Teorias {$this->t}", 'TPP', 0, 1995, 2015);
        $this->conn->update('researchers', ['work_agency' => 'Universidade de São Paulo'], ['id' => $id]);

        $records = array_filter($this->stats->getFig17FacultyExitsAndDestinations()['records'], fn($r) => ($r['name'] ?? '') === "Tito Teorias {$this->t}");
        $this->assertCount(1, $records);
        $this->assertSame('Teorias e Práticas Pedagógicas (DTPP)', array_values($records)[0]['department']);
    }
}
