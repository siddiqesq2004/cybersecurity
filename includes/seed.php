<?php
// Initial data: demo login, MITRE ATT&CK knowledge base and earlier hunt history.

function seed_database(PDO $pdo): void {
    $pdo->prepare('INSERT INTO users (username, full_name, password_hash) VALUES (?,?,?)')
        ->execute(['analyst', 'SOC Analyst', password_hash('analyst123', PASSWORD_DEFAULT)]);

    $kb = json_decode(file_get_contents(__DIR__ . '/../data/knowledge/mitre_attack.json'), true);
    $ins = $pdo->prepare('INSERT INTO knowledge (ref, name, tactic, description, weight) VALUES (?,?,?,?,?)');
    foreach ($kb as $t) {
        $ins->execute([$t['id'], $t['name'], $t['tactic'], $t['description'], 0.50]);
    }

    // Outcomes of earlier hunts, already stored in investigation memory.
    $history = [
        ['INV-0091', 'validated', 'Credential stuffing against VPN portal', 'Many failed VPN logons from rotating foreign IP addresses using a shared username list, followed by one successful logon', 'vpn-gw-01', 14],
        ['INV-0094', 'validated', 'LSASS dump with renamed procdump', 'Non-system process opens LSASS with read access and writes a memory dump file to a temp folder', 'HR-WS-077', 9],
        ['INV-0097', 'rejected', 'Bulk SMB reads by nightly backup job', 'Backup service account svc-backup reads many files over SMB from BKP-01 inside the 01:00-03:00 backup window, signed Veeam agent', 'svc-backup', 31],
        ['INV-0099', 'rejected', 'Port scan from vulnerability scanner', 'Nessus scanner SEC-SCAN-01 sweeps subnet ports during scheduled weekly scan window', 'SEC-SCAN-01', 57],
        ['INV-0102', 'rejected', 'Scheduled task created by Intune', 'New scheduled task on managed workstation created by Intune management extension signed by tenant', 'FIN-WS-102', 22],
        ['INV-0104', 'validated', 'Phishing macro launches PowerShell', 'Office document macro spawns encoded PowerShell that downloads a second stage from a pastebin site', 'MKT-WS-019', 6],
        ['INV-0106', 'uncertain', 'TLS beacon to newly registered domain', 'Low-volume periodic TLS connections to a domain registered last week from a marketing workstation, vendor ownership unconfirmed', 'MKT-WS-019', 0],
    ];
    $m = $pdo->prepare('INSERT INTO memory (code, kind, title, pattern, entity, reuse_count, created_at) VALUES (?,?,?,?,?,?, NOW() - INTERVAL ? DAY)');
    foreach ($history as $i => $h) {
        $m->execute([$h[0], $h[1], $h[2], $h[3], $h[4], $h[5], 20 - $i * 2]);
    }

    // Novelty scores from earlier investigations that touched these entities.
    $traj = [
        'FIN-WS-114' => [0.12, 0.14, 0.11, 0.16, 0.19, 0.24, 0.31, 0.38, 0.47],
        'ENG-LT-031' => [0.18, 0.20, 0.17, 0.22, 0.21, 0.27, 0.29, 0.33, 0.36],
        'svc-backup' => [0.42, 0.37, 0.31, 0.26, 0.22, 0.20, 0.18, 0.17, 0.16],
    ];
    $n = $pdo->prepare('INSERT INTO novelty_history (entity, code, score, created_at) VALUES (?,?,?, NOW() - INTERVAL ? DAY)');
    foreach ($traj as $entity => $scores) {
        foreach ($scores as $i => $s) {
            $n->execute([$entity, sprintf('INV-%04d', 60 + $i * 5), $s, 30 - $i * 3]);
        }
    }

    $pdo->exec("INSERT INTO alerts (level, message) VALUES ('info', 'Knowledge base loaded: MITRE ATT&CK techniques ready for retrieval')");
}
