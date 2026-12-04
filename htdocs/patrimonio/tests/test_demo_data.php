<?php

declare(strict_types=1);

// Dados de demonstração (SQLite em memória): só entram em banco vazio, criam notas, ativos com patrimônio único e um baixado.
require_once __DIR__ . '/../app/demo_data.php';

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE invoices (id INTEGER PRIMARY KEY AUTOINCREMENT, accessKey TEXT UNIQUE, number TEXT, series TEXT, issuedAt TEXT, supplier TEXT, supplierCnpj TEXT, recipient TEXT, recipientCnpj TEXT, total REAL, status TEXT, source TEXT, xmlStatus TEXT, xml TEXT, notes TEXT)");
$pdo->exec("CREATE TABLE invoice_items (invoiceId INTEGER, id TEXT, originalDescription TEXT, name TEXT, quantity REAL, unit TEXT, unitValue REAL, total REAL, ncm TEXT, cfop TEXT, classification TEXT, category TEXT, location TEXT, patrimony TEXT, brand TEXT, color TEXT, type TEXT, `condition` TEXT, usefulLife INTEGER, notes TEXT, PRIMARY KEY (invoiceId, id))");
$pdo->exec("CREATE TABLE assets (id INTEGER PRIMARY KEY AUTOINCREMENT, sourceSheet TEXT, sourceRow INTEGER, classification TEXT, name TEXT, originalDescription TEXT, category TEXT, location TEXT, patrimony TEXT, brand TEXT, color TEXT, type TEXT, `condition` TEXT, invoiceNumber TEXT, invoiceId INTEGER, acquiredAt TEXT, quantity REAL, value REAL, usefulLife INTEGER, purchaseYear INTEGER, status TEXT, disposalDate TEXT, disposalReason TEXT, notes TEXT, original TEXT)");
$pdo->exec("CREATE TABLE asset_patrimony_registry (patrimony TEXT PRIMARY KEY, assetId INTEGER)");
$pdo->exec("CREATE TABLE catalogs (kind TEXT, value TEXT, PRIMARY KEY (kind, value))");

$failures = 0; $total = 0;
function check(bool $ok, string $label): void { global $failures, $total; $total++; if (!$ok) { $failures++; fwrite(STDERR, "FALHOU: $label\n"); } else echo "OK - $label\n"; }

$n = seed_patrimony_demo($pdo);
$q = fn(string $sql) => $pdo->query($sql)->fetchColumn();
check($n === (int)$q('SELECT COUNT(*) FROM assets') && $n > 60, "ativos criados ($n)");
check((int)$q("SELECT COUNT(*) FROM invoices WHERE status = 'registered'") === 3 && (int)$q("SELECT COUNT(*) FROM invoices WHERE status = 'draft'") === 1, 'três notas incorporadas e uma em rascunho');
check((int)$q('SELECT COUNT(*) FROM asset_patrimony_registry') === (int)$q("SELECT COUNT(*) FROM assets WHERE patrimony <> ''"), 'cada patrimônio registrado uma vez');
check((int)$q("SELECT COUNT(*) FROM assets WHERE classification = 'small' AND patrimony = ''") === 1, 'item de pequeno valor sem patrimônio');
check((int)$q("SELECT COUNT(*) FROM assets WHERE status = 'disposed'") === 1, 'um ativo baixado');
check(abs((float)$q("SELECT SUM(value) FROM assets WHERE invoiceId = 1") - (float)$q('SELECT total FROM invoices WHERE id = 1')) < 0.01, 'valores dos ativos somam a nota');
check((int)$q("SELECT COUNT(*) FROM catalogs WHERE kind = 'location'") === 8, 'locais cadastrados');
check((int)$q("SELECT COUNT(*) FROM invoices WHERE recipient <> 'Centro Universitário de Demonstração Ltda.'") === 0, 'todas as notas são da instituição fictícia');
try { seed_patrimony_demo($pdo); check(false, 'não preenche banco que já tem dados'); } catch (RuntimeException) { check(true, 'não preenche banco que já tem dados'); }
echo "$total verificações, $failures falhas\n";
exit($failures ? 1 : 0);
