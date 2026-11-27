<?php

declare(strict_types=1);

namespace App\Twig;

use App\Support\CechDepartments;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Exibição dos departamentos pelo cadastro oficial (`CechDepartments`): `codigo|dept_sigla` mostra a sigla oficial,
 * `codigo|dept_name` o nome oficial, `codigo|dept_label` o rótulo dos gráficos e `cech_departments()` lista o cadastro. Valores fora do cadastro aparecem como
 * vieram (em `dept_name`, o segundo argumento, quando informado). URLs e valores de filtro seguem com o código gravado.
 */
final class DepartmentExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('dept_sigla', [$this, 'sigla']),
            new TwigFilter('dept_name', [$this, 'name']),
            new TwigFilter('dept_label', [$this, 'label']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cech_departments', [CechDepartments::class, 'all']),
        ];
    }

    public function sigla(?string $code): string
    {
        return CechDepartments::sigla($code);
    }

    /** Rótulo dos gráficos ("Nome curto (SIGLA)"); fora do cadastro, o valor recebido. */
    public function label(?string $code): string
    {
        return CechDepartments::label($code) ?? (string)$code;
    }

    public function name(?string $code, ?string $fallback = null): string
    {
        return CechDepartments::name($code) ?? (string)($fallback ?? $code);
    }
}
