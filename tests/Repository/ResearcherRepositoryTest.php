<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Repository\ResearcherRepository;
use App\Tests\Service\Research\ResearchFixtures;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Agrupamento e filtro de departamentos pelas grafias equivalentes do cadastro oficial (`CechDepartments`).
 *
 * Os dados ficam numa transação revertida no tearDown.
 */
class ResearcherRepositoryTest extends KernelTestCase
{
    use ResearchFixtures;

    private ResearcherRepository $repo;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->conn = static::getContainer()->get('doctrine.dbal.default_connection');
        $this->repo = static::getContainer()->get(ResearcherRepository::class);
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

    public function testGrafiasEquivalentesFormamUmDepartamento(): void
    {
        $before = $this->facultyOf('PS');
        $ps = $this->insertResearcher("Paula Psico {$this->t}", 'PS');
        $dpsi = $this->insertResearcher("Pedro Psico {$this->t}", 'DPsi');

        $departments = $this->repo->findAllDistinctDepartments();
        $this->assertSame($before + 2, $this->facultyOf('PS', $departments));
        $this->assertNotContains('DPsi', array_column($departments, 'code'));
        $byCode = array_column($departments, null, 'code');
        $this->assertSame('Departamento de Psicologia', $byCode['PS']['name']);

        $top = array_column($this->repo->findTopDepartments(100), null, 'departmentCode');
        $this->assertArrayNotHasKey('DPsi', $top);
        $this->assertSame('Departamento de Psicologia', $top['PS']['department']);

        $ids = array_map(static fn($r) => (int)$r->getId(), $this->repo->findByDepartmentCodeOrName('PS'));
        $this->assertContains($ps, $ids);
        $this->assertContains($dpsi, $ids);
    }

    /** @param list<array{code: string, facultyCount: int}>|null $departments */
    private function facultyOf(string $code, ?array $departments = null): int
    {
        foreach ($departments ?? $this->repo->findAllDistinctDepartments() as $d) {
            if ($d['code'] === $code) {
                return (int)$d['facultyCount'];
            }
        }

        return 0;
    }
}
