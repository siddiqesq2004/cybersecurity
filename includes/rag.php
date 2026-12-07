<?php
// Retrieval-Augmented Generation: vector search over the knowledge base and investigation memory.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/llm.php';

// Make sure every row has an embedding from the current embedding model.
function ensure_embeddings(string $table): void {
    $model = embed_model_name();
    $textExpr = $table === 'knowledge'
        ? "CONCAT(ref, ' ', name, '. ', tactic, '. ', description)"
        : "CONCAT(title, '. ', pattern, '. ', entity)";
    $rows = q("SELECT id, $textExpr AS t FROM $table WHERE embed_model IS NULL OR embed_model <> ?", [$model])->fetchAll();
    $upd = db()->prepare("UPDATE $table SET embedding = ?, embed_model = ? WHERE id = ?");
    foreach ($rows as $r) {
        $upd->execute([json_encode(embed($r['t'])), $model, $r['id']]);
    }
}

function search_knowledge(string $query, int $k = 3): array {
    ensure_embeddings('knowledge');
    $qv = embed($query);
    $out = [];
    foreach (q('SELECT id, ref, name, tactic, description, weight, embedding FROM knowledge')->fetchAll() as $r) {
        $sim = cosine($qv, json_decode($r['embedding'], true));
        // Learned weight nudges ranking: patterns confirmed in past investigations rank higher.
        $r['score'] = round($sim * (0.85 + 0.3 * (float) $r['weight']), 3);
        $r['similarity'] = round($sim, 3);
        unset($r['embedding']);
        $out[] = $r;
    }
    usort($out, fn($a, $b) => $b['score'] <=> $a['score']);
    return array_slice($out, 0, $k);
}

function search_memory(string $query, int $k = 3, ?int $excludeInvestigation = null): array {
    ensure_embeddings('memory');
    $qv = embed($query);
    $out = [];
    foreach (q('SELECT id, investigation_id, code, kind, title, pattern, entity, reuse_count, embedding FROM memory')->fetchAll() as $r) {
        if ($excludeInvestigation && (int) $r['investigation_id'] === $excludeInvestigation) continue;
        $r['similarity'] = round(cosine($qv, json_decode($r['embedding'], true)), 3);
        unset($r['embedding']);
        $out[] = $r;
    }
    usort($out, fn($a, $b) => $b['similarity'] <=> $a['similarity']);
    return array_slice($out, 0, $k);
}
