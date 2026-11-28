<?php
declare(strict_types=1);

namespace OneGTMLab\Acv;

/**
 * Average contract value from a contracts CSV (customer, annual_value[, segment, term_months]).
 * ACV = total annual contract value / number of contracts. Multi-year totals are normalised to a yearly figure
 * when term_months is given and total_value is used instead of annual_value.
 */
final class Acv
{
    /** @return array{count:int,total:float,acv:float,median:float,bySegment:array<string,array{count:int,acv:float}>} */
    public static function fromRows(array $rows): array
    {
        $vals = [];
        $seg = [];
        foreach ($rows as $i => $r) {
            $v = self::yearly($r, $i + 2);
            $vals[] = $v;
            $s = trim((string) ($r['segment'] ?? '')) ?: 'all';
            $seg[$s][] = $v;
        }
        $n = count($vals);
        if ($n === 0) {
            return ['count' => 0, 'total' => 0.0, 'acv' => 0.0, 'median' => 0.0, 'bySegment' => []];
        }
        sort($vals);
        $mid = intdiv($n, 2);
        $median = $n % 2 ? $vals[$mid] : ($vals[$mid - 1] + $vals[$mid]) / 2;
        $by = [];
        foreach ($seg as $name => $list) {
            $by[$name] = ['count' => count($list), 'acv' => array_sum($list) / count($list)];
        }
        ksort($by);
        return ['count' => $n, 'total' => array_sum($vals), 'acv' => array_sum($vals) / $n, 'median' => $median, 'bySegment' => $by];
    }

    /** @param array<string,string> $r */
    private static function yearly(array $r, int $line): float
    {
        $annual = trim((string) ($r['annual_value'] ?? ''));
        if ($annual !== '') {
            $v = self::num($annual, $line);
        } else {
            $total = trim((string) ($r['total_value'] ?? ''));
            $months = (float) ($r['term_months'] ?? 0);
            if ($total === '' || $months <= 0) {
                throw new \InvalidArgumentException("line $line: need annual_value, or total_value with term_months");
            }
            $v = self::num($total, $line) / ($months / 12);
        }
        if ($v < 0) {
            throw new \InvalidArgumentException("line $line: value cannot be negative");
        }
        return $v;
    }

    private static function num(string $s, int $line): float
    {
        $c = str_replace([',', '$', ' '], '', $s);
        if (!is_numeric($c)) {
            throw new \InvalidArgumentException("line $line: not a number: $s");
        }
        return (float) $c;
    }

    /** @return list<array<string,string>> */
    public static function parseCsv(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), static fn($l) => $l !== ''));
        if ($lines === []) {
            return [];
        }
        $head = array_map('trim', str_getcsv(array_shift($lines), ',', '"', ''));
        $out = [];
        foreach ($lines as $l) {
            $cells = str_getcsv($l, ',', '"', '');
            $out[] = array_combine($head, array_pad(array_slice($cells, 0, count($head)), count($head), ''));
        }
        return $out;
    }

    public static function render(array $r): string
    {
        $o = sprintf("contracts %d, total %s, ACV %s, median %s\n", $r['count'], number_format($r['total']), number_format($r['acv']), number_format($r['median']));
        foreach ($r['bySegment'] as $name => $s) {
            $o .= sprintf("  %-14s %3d contracts  ACV %s\n", $name, $s['count'], number_format($s['acv']));
        }
        return $o;
    }
}
