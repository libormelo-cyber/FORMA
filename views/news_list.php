<div class="wrap page">
  <?= breadcrumbs(['Aktuality' => '']) ?>
  <h1>Aktuality</h1>
  <?php if (!$news): ?><p>Zatím žádné aktuality.</p><?php endif; ?>
  <div class="grid news-grid">
  <?php foreach ($news as $n): ?>
    <a class="card news" href="<?= e(url('aktuality/' . $n['slug'])) ?>">
      <?php if ($n['image']): ?><img src="<?= e(img_url($n['image'])) ?>" alt="" loading="lazy"><?php endif; ?>
      <div class="card-body"><div class="muted small"><?= e(fmt_date($n['published_at'])) ?></div><h3><?= e($n['title']) ?></h3><p><?= e($n['perex']) ?></p></div>
    </a>
  <?php endforeach; ?>
  </div>
</div>
