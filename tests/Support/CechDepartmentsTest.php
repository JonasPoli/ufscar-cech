<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Support\CechDepartments;
use PHPUnit\Framework\TestCase;

/**
 * Cadastro oficial dos departamentos do CECH: grafias equivalentes, siglas, nomes e rótulos.
 */
class CechDepartmentsTest extends TestCase
{
    /**
     * @dataProvider spellings
     */
    public function testGrafiaEquivalenteViraOCodigoGravado(string $value, ?string $expected): void
    {
        $this->assertSame($expected, CechDepartments::canonicalCode($value));
    }

    public static function spellings(): array
    {
        return [
            'código gravado' => ['PS', 'PS'],
            'sigla antiga do admin' => ['DPsi', 'PS'],
            'sem diferenciar caixa' => ['dpsi', 'PS'],
            'sigla oficial' => ['DPSi', 'PS'],
            'nome oficial' => ['Departamento de Psicologia', 'PS'],
            'formato do importador' => ['Departamento (IFD)', 'IFD'],
            'sigla oficial de IFD' => ['DIFD', 'IFD'],
            'sigla inventada antiga' => ['DME', 'IFD'],
            'nome antigo de IFD' => ['Departamento de Metodologia de Ensino / Formação Docente', 'IFD'],
            'nome antigo de TPP' => ['Departamento de Teoria e Prática Pedagógica', 'TPP'],
            'nome antigo de CA' => ['Departamento de Ciências Ambientais', 'CA'],
            'DCAm' => ['DCAm', 'CA'],
            'Ciências Sociais antiga' => ['DCSo', 'CS'],
            'Sociologia oficial' => ['DS', 'SO'],
            'Sociologia antiga' => ['DSo', 'SO'],
            'espaços nas pontas' => ['  LE ', 'LE'],
            'desconhecido' => ['XYZ', null],
            'vazio' => ['', null],
        ];
    }

    public function testSiglasNomesERotulosOficiais(): void
    {
        $this->assertSame('DIFD', CechDepartments::sigla('IFD'));
        $this->assertSame('Departamento Interdisciplinar de Formação Docente', CechDepartments::name('IFD'));
        $this->assertSame('Interdisciplinar de Formação Docente (DIFD)', CechDepartments::label('IFD'));
        $this->assertSame('Departamento de Teorias e Práticas Pedagógicas', CechDepartments::name('DTPP'));
        $this->assertSame('Teorias e Práticas Pedagógicas (DTPP)', CechDepartments::label('TPP'));
        $this->assertSame('Colégio de Aplicação da UFSCar', CechDepartments::name('CA'));
        $this->assertSame('Colégio de Aplicação', CechDepartments::label('CA'));
        $this->assertSame('DS', CechDepartments::sigla('SO'));
        $this->assertSame('DPSi', CechDepartments::sigla('DPsi'));
    }

    public function testValorForaDoCadastroValeSoPorSiMesmo(): void
    {
        $this->assertSame('XYZ', CechDepartments::sigla('XYZ'));
        $this->assertNull(CechDepartments::name('XYZ'));
        $this->assertNull(CechDepartments::label('XYZ'));
        $this->assertSame(['XYZ'], CechDepartments::filterValues('XYZ'));
    }

    public function testFiltroJuntaTodasAsGrafias(): void
    {
        $values = CechDepartments::filterValues('DPSi');
        foreach (['PS', 'DPsi', 'DPSi', 'Departamento de Psicologia'] as $spelling) {
            $this->assertContains($spelling, $values);
        }
        $this->assertNotContains('LE', $values);
    }

    public function testCadastroTemOsOnzeDepartamentos(): void
    {
        $codes = array_column(CechDepartments::all(), 'code');
        sort($codes);
        $this->assertSame(['AC', 'CA', 'CI', 'CS', 'ED', 'FI', 'IFD', 'LE', 'PS', 'SO', 'TPP'], $codes);
    }
}
