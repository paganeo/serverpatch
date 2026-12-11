<?php

declare(strict_types=1);

use App\Support\Security;

$e = static fn(?string $v): string => Security::e($v);
?>
<h1>Official Security &amp; Patch News</h1>
<p style="color:var(--text-muted);">
  Aggregated hourly from official, public vendor and government RSS/Atom feeds:
  <strong>CISA Cybersecurity Advisories</strong>, <strong>Microsoft MSRC Security Blog</strong>,
  <strong>Ubuntu Security Notices</strong>, and <strong>Debian Security Announcements</strong>.
</p>

<div class="grid-2">
  <?php if (empty($news)): ?>
    <div class="card">No news items ingested yet. The hourly worker will populate this feed automatically.</div>
  <?php else: ?>
    <?php foreach ($news as $n): ?>
      <article class="card" style="margin-bottom:0;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.4rem;">
          <span class="chip chip-neutral"><?= $e($n['source_name']) ?></span>
          <time style="font-size:0.8rem;color:var(--text-muted);"><?= $e(substr((string) $n['published_at'], 0, 16)) ?> UTC</time>
        </div>
        <h2 style="font-size:1.05rem;margin-bottom:0.4rem;">
          <a href="<?= $e($n['canonical_url']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($n['title']) ?></a>
        </h2>
        <?php if (!empty($n['summary'])): ?>
          <p style="font-size:0.88rem;color:var(--text-muted);margin-bottom:0.5rem;"><?= $e(mb_substr((string) $n['summary'], 0, 220)) ?>...</p>
        <?php endif; ?>
        <a class="btn btn-sm" href="<?= $e($n['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">Read Official Source &rarr;</a>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
