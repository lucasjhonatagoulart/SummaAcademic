<?php

declare(strict_types=1);

// Dados de demonstração do Patrimônio (fictícios): contas, locais, notas incorporadas e em rascunho,
// ativos com número de patrimônio, um ativo sem nota e um baixado. Só roda em banco sem notas e sem ativos.

function patrimony_demo_is_empty(PDO $pdo): bool
{
    return (int)$pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn() === 0
        && (int)$pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn() === 0;
}

/** Preenche o banco com a instituição fictícia "Centro Universitário de Demonstração". Devolve quantos ativos criou. */
function seed_patrimony_demo(PDO $pdo): int
{
    if (!patrimony_demo_is_empty($pdo)) throw new RuntimeException('O banco já tem notas ou ativos; os dados de demonstração só entram num banco vazio.');
    $categories = ['Móveis e Utensílios', 'Equip.Info e Periféricos', 'Máquinas e Equipamentos', 'Laboratório', 'Software'];
    $locations = ['Campus Centro · Secretaria', 'Campus Centro · Biblioteca', 'Campus Centro · Laboratório de Informática 1', 'Campus Centro · Sala 201', 'Campus Centro · Sala 202', 'Campus Norte · Recepção', 'Campus Norte · Laboratório de Química', 'Almoxarifado'];
    $cat = $pdo->prepare('INSERT INTO catalogs (kind, value) VALUES (?, ?)');
    foreach ($categories as $c) $cat->execute(['category', $c]);
    foreach ($locations as $l) $cat->execute(['location', $l]);

    $year = (int)date('Y');
    // [número, emissão, fornecedor, CNPJ, situação, itens: [nome, qtd, unidade, valor un., classificação, conta, local, patrimônio inicial, marca]]
    $invoices = [
        ['000184552', ($year - 1) . '-03-14', 'Delta Informática Ltda.', '12.345.678/0001-90', 'registered', [
            ['Computador desktop Core i5, 16 GB, SSD 512 GB', 12, 'un.', 3890.00, 'fixed', 'Equip.Info e Periféricos', 'Campus Centro · Laboratório de Informática 1', 1001, 'Dell'],
            ['Monitor 24" Full HD', 12, 'un.', 899.00, 'fixed', 'Equip.Info e Periféricos', 'Campus Centro · Laboratório de Informática 1', 1013, 'LG'],
            ['Teclado e mouse USB', 12, 'kit', 89.90, 'small', 'Equip.Info e Periféricos', 'Campus Centro · Laboratório de Informática 1', 0, 'Logitech'],
        ]],
        ['000027731', ($year - 1) . '-07-02', 'Móveis Escolares Horizonte S.A.', '23.456.789/0001-01', 'registered', [
            ['Carteira universitária com prancheta', 40, 'un.', 389.00, 'fixed', 'Móveis e Utensílios', 'Campus Centro · Sala 201', 2001, ''],
            ['Mesa do professor 120 x 60 cm', 2, 'un.', 749.00, 'fixed', 'Móveis e Utensílios', 'Campus Centro · Sala 202', 2041, ''],
            ['Armário de aço 2 portas', 3, 'un.', 1290.00, 'fixed', 'Móveis e Utensílios', 'Campus Centro · Secretaria', 2043, 'Pandin'],
        ]],
        ['000009120', $year . '-02-20', 'Labtec Científica Ltda.', '34.567.890/0001-12', 'registered', [
            ['Balança analítica 0,0001 g', 1, 'un.', 7450.00, 'fixed', 'Laboratório', 'Campus Norte · Laboratório de Química', 3001, 'Shimadzu'],
            ['Capela de exaustão de gases', 1, 'un.', 12800.00, 'fixed', 'Laboratório', 'Campus Norte · Laboratório de Química', 3002, ''],
        ]],
        ['000315870', $year . '-' . date('m') . '-05', 'Áudio & Imagem Distribuidora', '45.678.901/0001-23', 'draft', [
            ['Projetor multimídia 3.600 lumens', 4, 'un.', 2799.00, 'fixed', '', '', 0, 'Epson'],
            ['Suporte de teto para projetor', 4, 'un.', 119.00, 'fixed', '', '', 0, ''],
        ]],
    ];
    $insInvoice = $pdo->prepare("INSERT INTO invoices (accessKey,number,series,issuedAt,supplier,supplierCnpj,recipient,recipientCnpj,total,status,source,xmlStatus,xml,notes) VALUES (NULL,?,'1',?,?,?,'Centro Universitário de Demonstração Ltda.','11.222.333/0001-81',?,?,'manual','',NULL,?)");
    $insItem = $pdo->prepare("INSERT INTO invoice_items (invoiceId,id,originalDescription,name,quantity,unit,unitValue,total,ncm,cfop,classification,category,location,patrimony,brand,color,type,`condition`,usefulLife,notes) VALUES (?,?,?,?,?,?,?,?,'','',?,?,?,?,?,'','','Novo',?,'')");
    $insAsset = $pdo->prepare("INSERT INTO assets (sourceSheet,sourceRow,classification,name,originalDescription,category,location,patrimony,brand,color,type,`condition`,invoiceNumber,invoiceId,acquiredAt,quantity,value,usefulLife,purchaseYear,status,disposalReason,notes,original) VALUES (?,?,?,?,?,?,?,?,?,'','','Novo',?,?,?,?,?,?,?,'active','','',NULL)");
    $insReg = $pdo->prepare('INSERT INTO asset_patrimony_registry (patrimony, assetId) VALUES (?, ?)');
    $count = 0;
    foreach ($invoices as [$number, $issued, $supplier, $cnpj, $status, $items]) {
        $total = 0.0; foreach ($items as $it) $total += $it[1] * $it[3];
        $insInvoice->execute([$number, $issued, $supplier, $cnpj, number_format($total, 2, '.', ''), $status, $status === 'draft' ? 'Nota de demonstração aguardando classificação.' : 'Nota de demonstração.']);
        $invoiceId = (int)$pdo->lastInsertId();
        foreach ($items as $idx => [$name, $qty, $unit, $price, $class, $category, $location, $first, $brand]) {
            $life = $class === 'small' ? 2 : 10;
            $tokens = $first > 0 ? array_map('strval', range($first, $first + $qty - 1)) : [];
            $insItem->execute([$invoiceId, 'item-' . ($idx + 1), $name, $name, number_format($qty, 3, '.', ''), $unit, number_format($price, 6, '.', ''), number_format($qty * $price, 2, '.', ''), $class, $category, $location, implode(', ', $tokens), $brand, $life]);
            if ($status !== 'registered') continue;
            $allocations = $tokens ? array_map(static fn(string $t): array => [$t, 1, $price], $tokens) : [['', $qty, $qty * $price]];
            foreach ($allocations as [$token, $q, $value]) {
                $insAsset->execute(['NF-e', $idx + 1, $class, $name, $name, $category, $location, $token, $brand, $number, $invoiceId, $issued, number_format($q, 3, '.', ''), number_format($value, 2, '.', ''), $life, (int)substr($issued, 0, 4)]);
                $assetId = (int)$pdo->lastInsertId();
                if ($token !== '') $insReg->execute([$token, $assetId]);
                $count++;
            }
        }
    }
    // Ativos sem nota (doação e inventário antigo) e um ativo baixado
    $manual = [
        ['Sofá de 3 lugares (doação da associação de ex-alunos)', 'Móveis e Utensílios', 'Campus Norte · Recepção', '2050', 650.00, ($year - 2) . '-09-10'],
        ['Estante de aço para acervo', 'Móveis e Utensílios', 'Campus Centro · Biblioteca', '2051', 980.00, ($year - 4) . '-05-22'],
        ['Impressora multifuncional laser', 'Equip.Info e Periféricos', 'Campus Centro · Secretaria', '1030', 2150.00, ($year - 5) . '-02-03'],
    ];
    foreach ($manual as [$name, $category, $location, $token, $value, $acq]) {
        $insAsset->execute(['manual', null, 'fixed', $name, $name, $category, $location, $token, '', '', null, $acq, '1.000', number_format($value, 2, '.', ''), 10, (int)substr($acq, 0, 4)]);
        $assetId = (int)$pdo->lastInsertId();
        $insReg->execute([$token, $assetId]);
        $count++;
    }
    $pdo->prepare("UPDATE assets SET status = 'disposed', disposalDate = ?, disposalReason = 'Equipamento sem conserto; descartado como lixo eletrônico (demonstração).' WHERE patrimony = '1030'")->execute([date('Y-m-d', strtotime('-20 days'))]);
    return $count;
}
