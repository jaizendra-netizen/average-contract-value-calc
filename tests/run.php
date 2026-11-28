<?php
declare(strict_types=1);
require __DIR__ . '/../src/Acv.php';

use OneGTMLab\Acv\Acv;

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; if (!$ok) { $fail++; } }
$csv = "customer,annual_value,segment,total_value,term_months\na,12000,smb,,\nb,\"24,000\",smb,,\nc,,mid,90000,36\nd,60000,mid,,\n";
$r = Acv::fromRows(Acv::parseCsv($csv));
check('count', $r['count'] === 4);
check('total is yearly', abs($r['total'] - (12000 + 24000 + 30000 + 60000)) < 1e-6);
check('acv is the mean', abs($r['acv'] - 31500) < 1e-6);
check('median of four', abs($r['median'] - 27000) < 1e-6);
check('segments', $r['bySegment']['mid']['count'] === 2 && abs($r['bySegment']['smb']['acv'] - 18000) < 1e-6);
check('multi-year is normalised', abs(Acv::fromRows([['total_value' => '90000', 'term_months' => '36']])['acv'] - 30000) < 1e-6);
check('empty input', Acv::fromRows([])['count'] === 0);
$threw = false; try { Acv::fromRows([['annual_value' => 'lots']]); } catch (\InvalidArgumentException) { $threw = true; }
check('non-numeric rejected', $threw);
$threw = false; try { Acv::fromRows([['customer' => 'x']]); } catch (\InvalidArgumentException) { $threw = true; }
check('missing value rejected', $threw);
check('render shows ACV', str_contains(Acv::render($r), 'ACV 31,500'));
exit($fail);
