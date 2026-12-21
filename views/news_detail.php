<div class="wrap page narrow">
  <?= breadcrumbs(['Aktuality' => url('aktuality'), $n['title'] => '']) ?>
  <article>
    <div class="muted small"><?= e(fmt_date($n['published_at'])) ?></div>
    <h1><?= e($n['title']) ?></h1>
    <?php if ($n['image']): ?><img class="news-img" src="<?= e(img_url($n['image'])) ?>" alt=""><?php endif; ?>
    <div class="prose"><?php foreach (preg_split('~\R{2,}~', trim((string) $n['body'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
  </article>
</div>
