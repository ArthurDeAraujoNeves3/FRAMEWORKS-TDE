<?php

namespace App\Reports;

/**
 * Relatório tabular genérico, renderizado em PDF ou CSV.
 */
final class Report
{
    /**
     * @param  list<string>  $columns
     * @param  list<list<string|int|null>>  $rows
     * @param  array<string, string|int>  $summary
     */
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly string $period,
        public readonly array $columns,
        public readonly array $rows,
        public readonly array $summary = [],
    ) {}
}
