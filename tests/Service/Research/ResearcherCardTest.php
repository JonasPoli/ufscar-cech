<?php

declare(strict_types=1);

namespace App\Tests\Service\Research;

use App\Service\Research\ResearcherCard;
use PHPUnit\Framework\TestCase;

/**
 * Departamento do cartão de docente pelo cadastro oficial: código canônico, sigla e nome oficiais.
 */
class ResearcherCardTest extends TestCase
{
    private function card(?string $code, ?string $name): array
    {
        return ResearcherCard::fromRow(['id' => 1, 'full_name' => 'Docente Teste', 'slug' => 'docente-teste', 'id_lattes' => '1', 'department_code' => $code, 'department' => $name, 'status' => 1]);
    }

    public function testGrafiaAlternativaViraOCodigoDoCadastro(): void
    {
        $card = $this->card('DTPP', 'Departamento de Teoria e Prática Pedagógica');
        $this->assertSame('TPP', $card['departmentCode']);
        $this->assertSame('DTPP', $card['departmentSigla']);
        $this->assertSame('Departamento de Teorias e Práticas Pedagógicas', $card['department']);
    }

    public function testSemCodigoUsaONomeGravado(): void
    {
        $card = $this->card('', 'Departamento de Ciências Ambientais');
        $this->assertSame('CA', $card['departmentCode']);
        $this->assertSame('Colégio de Aplicação da UFSCar', $card['department']);
    }

    public function testForaDoCadastroMantemOGravado(): void
    {
        $card = $this->card('TST', 'Departamento de Teste');
        $this->assertSame('TST', $card['departmentCode']);
        $this->assertSame('TST', $card['departmentSigla']);
        $this->assertSame('Departamento de Teste', $card['department']);

        $empty = $this->card(null, null);
        $this->assertSame('', $empty['departmentCode']);
        $this->assertSame('', $empty['departmentSigla']);
    }
}
