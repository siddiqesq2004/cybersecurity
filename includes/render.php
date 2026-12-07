<?php
// HTML for one agent step. Used by the investigation page and by the step API.
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/agents.php';

function chips(array $refs): string {
    if (!$refs) return '';
    return '<div class="refs">' . implode('', array_map('ev_chip', $refs)) . '</div>';
}

function render_step(array $s, array $inv): string {
    $n = (int) $s['step_no'];
    $x = $s['extra'] ?? [];
    $meta = h($s['mode']) . ' · ' . number_format($s['duration_ms'] / 1000, 1) . ' s';
    $cls = $n === 4 ? 'card step hypo' : 'card step';
    ob_start(); ?>
<article class="<?= $cls ?>" id="step-<?= $n ?>">
  <div class="step-head"><span class="n"><?= sprintf('%02d', $n) ?></span><h3><?= h($s['agent']) ?><?= $n === 4 ? ' <span class="muted mono" style="font-size:12px;font-weight:400">ECTHA</span>' : '' ?></h3><span class="meta"><?= $meta ?></span></div>

  <?php if ($n === 6): ?>
    <div class="verdict-row">
      <div>
        <div class="small muted">Verdict</div>
        <div class="verdict-word <?= h($x['verdict']) ?>"><?= h($x['label']) ?></div>
      </div>
      <div class="meters">
        <div><div class="meter-top"><span class="muted">Confidence</span><span class="mono num"><?= number_format($x['confidence'], 2) ?></span></div><div class="track"><div class="fill sec" style="width:<?= $x['confidence'] * 100 ?>%"></div></div></div>
        <div><div class="meter-top"><span class="muted">Novelty</span><span class="mono num"><?= number_format($x['novelty'], 2) ?></span></div><div class="track"><div class="fill neg" style="width:<?= $x['novelty'] * 100 ?>%"></div></div></div>
      </div>
    </div>
    <p class="out" style="margin-top:16px"><?= h($s['output']) ?></p>
    <ul class="checks">
      <?php foreach ($x['checks'] as $c): ?>
        <li><?= $c['ok'] ? '<span class="ok">' . icon('check', 14) . '</span>' : '<span class="no">' . icon('x', 14) . '</span>' ?><span><?= h($c['check']) ?></span><?php if (!empty($c['note'])): ?><span class="mono muted small" style="margin-left:auto"><?= h($c['note']) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
    <ul class="reasons"><?php foreach ($x['reasons'] as $r): ?><li><?= h($r) ?></li><?php endforeach; ?></ul>
    <div class="verdict-foot">
      <?php $kind = ['novel' => 'validated', 'known' => 'validated', 'rejected' => 'rejected', 'uncertain' => 'uncertain'][$x['verdict']]; ?>
      Stored in investigation memory as <?= $kind ?> experience · <a href="memory.php?kind=<?= $kind ?>">View memory</a>
      <?php if ($x['verdict'] === 'uncertain'): ?> · <a href="contradictions.php?id=<?= (int) $inv['id'] ?>">Resolve the contradiction</a><?php endif; ?>
    </div>

  <?php elseif ($n === 5): ?>
    <p class="out" style="margin-bottom:16px"><?= h($s['output']) ?></p>
    <?php foreach ($x['challenges'] ?? [] as $c): ?>
      <div class="challenge">
        <div class="claim"><span class="ch-mark <?= $c['holds'] ? 'holds' : '' ?>"><?= $c['holds'] ? 'Holds' : 'Refuted' ?></span><p><?= h($c['claim']) ?></p></div>
        <div class="reb"><span class="ch-mark">Evidence check</span><p><?= h($c['rebuttal']) ?></p><?= chips($c['refs']) ?></div>
      </div>
    <?php endforeach; ?>

  <?php elseif ($n === 4): ?>
    <p class="out"><?= h($s['output']) ?></p>
    <?php if (!empty($x['techniques'])): ?>
      <div class="chain"><?php foreach ($x['techniques'] as $i => $t): ?><?= $i ? '<span class="arrow">→</span>' : '' ?><span class="tag"><?= h($t) ?></span><?php endforeach; ?></div>
    <?php endif; ?>
    <?= chips($s['refs']) ?>

  <?php elseif ($n === 3): ?>
    <p class="out"><?= h($s['output']) ?></p>
    <div class="grid-2" style="margin-top:4px">
      <div>
        <div class="small muted" style="margin-top:12px">Knowledge base · MITRE ATT&amp;CK</div>
        <div class="kb-list">
          <?php foreach ($x['knowledge'] ?? [] as $k): ?>
            <div class="kb-row"><span class="mono muted"><?= h($k['ref']) ?></span><span><?= h($k['name']) ?></span><span class="mono num muted"><?= number_format($k['similarity'], 2) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div>
        <div class="small muted" style="margin-top:12px">Investigation memory · past cases</div>
        <div class="kb-list">
          <?php foreach ($x['memory'] ?? [] as $m): ?>
            <div class="kb-row" style="grid-template-columns:76px 1fr auto"><span class="mono muted"><?= h($m['code']) ?></span><span><span class="dot <?= h($m['kind']) ?>" style="margin-right:6px"></span><?= h($m['title']) ?></span><span class="mono num" style="color:<?= $m['similarity'] >= ($x['threshold'] ?? 1) ? 'var(--accent)' : 'var(--text-3)' ?>"><?= number_format($m['similarity'], 2) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <p class="small muted" style="margin-top:8px">Vector search with <?= h($x['embed_model'] ?? '') ?> · same-behavior threshold <?= number_format($x['threshold'] ?? 0, 2) ?></p>
    <?= chips($s['refs']) ?>

  <?php else: ?>
    <p class="out"><?= h($s['output']) ?></p>
    <?= chips($s['refs']) ?>
  <?php endif; ?>

  <?php if (!empty($s['prompt'])): ?>
    <?php $live = !str_contains($s['mode'], 'Built-in'); ?>
    <details class="prompt"><summary><?= $live ? 'View prompt sent to the LLM' : 'View agent prompt (not sent: Ollama offline, built-in reasoner answered)' ?></summary><pre><?= h($s['prompt']) ?></pre></details>
  <?php endif; ?>
</article>
<?php
    return ob_get_clean();
}

function render_pending(int $n): string {
    return '<article class="card step pending" id="step-' . $n . '"><div class="step-head"><span class="n">' . sprintf('%02d', $n) . '</span><h3>' . h(STEPS[$n]) . '</h3><span class="meta">waiting</span></div></article>';
}
