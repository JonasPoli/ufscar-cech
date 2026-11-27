<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

/**
 * Filtros de departamento nos templates: sigla e nome oficiais, valor gravado fora do cadastro.
 */
class DepartmentExtensionTest extends KernelTestCase
{
    public function testFiltrosDeSiglaENome(): void
    {
        self::bootKernel();
        /** @var Environment $twig */
        $twig = static::getContainer()->get('twig');
        $template = $twig->createTemplate("{{ 'SO'|dept_sigla }}|{{ 'XYZ'|dept_sigla }}|{{ 'DTPP'|dept_name }}|{{ 'XYZ'|dept_name('Outro') }}|{{ cech_departments()|length }}");

        $this->assertSame('DS|XYZ|Departamento de Teorias e Práticas Pedagógicas|Outro|11', $template->render());
    }
}
