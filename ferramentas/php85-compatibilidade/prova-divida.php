<?php

declare(strict_types=1);

$source = $argv[1] ?? dirname(__DIR__, 2) . '/ecidade/classes/db_divida_classe.php';
require_once $source;

$reflection = new ReflectionClass('cl_divida');
$divida = $reflection->newInstanceWithoutConstructor();
$cases = [
    ['', '-1,-2,-3'],
    ['2026', '2025,2024,2023'],
    ['2026-12-01', '2025,2024,2023'],
    ['0000', '-1,-2,-3'],
    ['texto', '-1,-2,-3'],
    ['2026texto', '2025,2024,2023'],
    ['2026.5', '2025.5,2024.5,2023.5'],
    ['1e3', '999,998,997'],
    [' 2026 ', '2025,2024,2023'],
];

$queries = [];
foreach ($cases as [$input, $expected]) {
    $sql = $divida->sql_queryDebitosAnteriores($input);
    if (!preg_match('/where extract\( year from arrepaga\.k00_dtpaga\) in \(([^)]+)\)/', $sql, $match)) {
        throw new RuntimeException('Filtro de exercicios ausente.');
    }
    if ($match[1] !== $expected) {
        throw new RuntimeException('Exercicios diferentes da referencia para ' . json_encode($input));
    }
    $queries[] = $sql;
}

echo json_encode(['casos' => count($cases), 'queries' => $queries], JSON_THROW_ON_ERROR), "\n";
