<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Cadastro oficial dos departamentos do CECH: código gravado (o da planilha do CECH, usado em URLs, filtros e API),
 * sigla oficial, nome oficial e nome curto, mais as grafias equivalentes conhecidas (siglas antigas, siglas do admin
 * e nomes antigos). É a única fonte dos nomes e siglas que o portal exibe.
 *
 * Valores fora do cadastro continuam valendo só por si mesmos: `canonicalCode()` devolve null e os demais métodos
 * devolvem o valor recebido.
 */
final class CechDepartments
{
    /** código gravado => [sigla oficial, nome oficial, nome curto] */
    private const DEPARTMENTS = [
        'AC' => ['DAC', 'Departamento de Artes e Comunicação', 'Artes e Comunicação'],
        'CI' => ['DCI', 'Departamento de Ciência da Informação', 'Ciência da Informação'],
        'CS' => ['DCSo', 'Departamento de Ciências Sociais', 'Ciências Sociais'],
        'ED' => ['DEd', 'Departamento de Educação', 'Educação'],
        'FI' => ['DFil', 'Departamento de Filosofia', 'Filosofia'],
        'IFD' => ['DIFD', 'Departamento Interdisciplinar de Formação Docente', 'Interdisciplinar de Formação Docente'],
        'LE' => ['DL', 'Departamento de Letras', 'Letras'],
        'PS' => ['DPSi', 'Departamento de Psicologia', 'Psicologia'],
        'SO' => ['DS', 'Departamento de Sociologia', 'Sociologia'],
        'TPP' => ['DTPP', 'Departamento de Teorias e Práticas Pedagógicas', 'Teorias e Práticas Pedagógicas'],
        // A sigla do Colégio de Aplicação não foi informada; até a confirmação, vale o código gravado.
        'CA' => ['CA', 'Colégio de Aplicação da UFSCar', 'Colégio de Aplicação'],
    ];

    /** código gravado => outras grafias (siglas antigas ou do admin e nomes antigos) */
    private const ALIASES = [
        'AC' => ['DAC'],
        'CI' => ['DCI'],
        'CS' => ['DCSo', 'DCS'],
        'ED' => ['DEd', 'DEn', 'DEC', 'Departamento de Educação e Comunicação'],
        'FI' => ['FIL', 'DFil', 'DF'],
        'IFD' => ['DIFD', 'DME', 'DMTE', 'Departamento de Metodologia de Ensino / Formação Docente', 'Departamento de Metodologia de Ensino', 'Departamento de Metodologia e Teoria da Educação'],
        'LE' => ['DL'],
        'PS' => ['DPsi', 'DPSi', 'DPPSI'],
        'SO' => ['DS', 'DSo'],
        'TPP' => ['DTPP', 'DTE', 'Departamento de Teoria e Prática Pedagógica', 'Departamento de Teoria e Prática da Educação'],
        'CA' => ['DCA', 'DCAm', 'CAp', 'Departamento de Ciências Ambientais'],
    ];

    /** @var array<string, string>|null grafia normalizada => código gravado */
    private static ?array $lookup = null;

    /**
     * Código gravado do departamento a que o valor pertence (código, sigla, sigla antiga, nome oficial, nome antigo
     * ou "Departamento (X)"), sem diferenciar maiúsculas e minúsculas; null fora do cadastro.
     */
    public static function canonicalCode(?string $value): ?string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        $lookup = self::lookup();
        $key = mb_strtolower($value);
        if (isset($lookup[$key])) {
            return $lookup[$key];
        }
        if (preg_match('/^Departamento \(([^)]+)\)$/u', $value, $m)) {
            return $lookup[mb_strtolower(trim($m[1]))] ?? null;
        }

        return null;
    }

    /** Sigla oficial; fora do cadastro, o valor recebido. */
    public static function sigla(?string $value): string
    {
        $code = self::canonicalCode($value);

        return $code !== null ? self::DEPARTMENTS[$code][0] : trim((string)$value);
    }

    /** Nome oficial; null fora do cadastro. */
    public static function name(?string $value): ?string
    {
        $code = self::canonicalCode($value);

        return $code !== null ? self::DEPARTMENTS[$code][1] : null;
    }

    /** Nome curto (sem "Departamento de"); null fora do cadastro. */
    public static function shortName(?string $value): ?string
    {
        $code = self::canonicalCode($value);

        return $code !== null ? self::DEPARTMENTS[$code][2] : null;
    }

    /**
     * Rótulo dos gráficos: "Nome curto (SIGLA)", ou só o nome curto quando não há sigla oficial (sigla igual ao
     * código gravado); null fora do cadastro.
     */
    public static function label(?string $value): ?string
    {
        $code = self::canonicalCode($value);
        if ($code === null) {
            return null;
        }
        [$sigla, , $short] = self::DEPARTMENTS[$code];

        return $sigla === $code ? $short : "{$short} ({$sigla})";
    }

    /**
     * Todas as grafias gravadas que valem pelo departamento do valor, para `IN (...)`; fora do cadastro, só o valor.
     *
     * @return list<string>
     */
    public static function filterValues(string $value): array
    {
        $code = self::canonicalCode($value);
        if ($code === null) {
            return [$value];
        }

        return array_values(array_unique([$code, self::DEPARTMENTS[$code][0], self::DEPARTMENTS[$code][1], ...self::ALIASES[$code]]));
    }

    /**
     * Departamentos do cadastro, na ordem do nome oficial.
     *
     * @return list<array{code: string, sigla: string, name: string, shortName: string}>
     */
    public static function all(): array
    {
        $all = [];
        foreach (self::DEPARTMENTS as $code => [$sigla, $name, $short]) {
            $all[] = ['code' => $code, 'sigla' => $sigla, 'name' => $name, 'shortName' => $short];
        }
        usort($all, static fn(array $a, array $b) => strcmp($a['name'], $b['name']));

        return $all;
    }

    /** @return array<string, string> */
    private static function lookup(): array
    {
        if (self::$lookup === null) {
            self::$lookup = [];
            foreach (self::DEPARTMENTS as $code => [$sigla, $name]) {
                foreach ([$code, $sigla, $name, ...self::ALIASES[$code]] as $spelling) {
                    self::$lookup[mb_strtolower($spelling)] = $code;
                }
            }
        }

        return self::$lookup;
    }
}
