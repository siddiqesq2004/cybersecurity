<?php
// Creating investigations from sample datasets or uploaded CSV files.
require_once __DIR__ . '/fusion.php';

function sample_datasets(): array {
    return json_decode(file_get_contents(__DIR__ . '/../data/samples/index.json'), true);
}

/** Create an investigation from a CSV file. Returns [investigation id, errors]. */
function create_investigation_from_csv(string $path, string $datasetName, ?string $title = null): array {
    [$rows, $errors] = parse_evidence_csv($path);
    if (!$rows) return [null, $errors ?: ['The file has no events']];
    $entity = main_entity($rows);
    $title = $title ?: 'Activity on ' . $entity . ' (' . count($rows) . ' events)';
    $next = (int) q('SELECT COALESCE(MAX(id), 0) + 1 FROM investigations')->fetchColumn();
    $code = sprintf('INV-%04d', 400 + $next);
    while (q('SELECT 1 FROM investigations WHERE code = ?', [$code])->fetchColumn()) {
        $next++;
        $code = sprintf('INV-%04d', 400 + $next);
    }
    q('INSERT INTO investigations (code, title, entity, dataset) VALUES (?,?,?,?)', [$code, $title, $entity, $datasetName]);
    $id = (int) db()->lastInsertId();
    fuse_and_store($id, $rows);
    return [$id, $errors];
}
