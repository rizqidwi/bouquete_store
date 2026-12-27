<?php
use App\Core\View;
/** @var array $setup */
/** @var array $products */
?>
<section class="mb-6 rounded-2xl p-6 text-white shadow" style="background: <?= View::e($setup['theme_primary_hex'] ?? '#B05063') ?>;">
  <h1 class="text-2xl font-bold"><?= View::e($setup['store_name'] ?? 'BouquetStore') ?></h1>
  <p class="mt-1 text-sm opacity-90"><?= View::e($setup['tagline'] ?? '') ?></p>
</section>

<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  <?php foreach ($products as $p): ?>
    <article class="rounded-2xl border p-5 shadow-sm" style="background: <?= View::e($setup['theme_card_hex'] ?? '#FFFDFB') ?>;">
      <div class="text-xs font-bold uppercase text-stone-500"><?= View::e($p['category']) ?></div>
      <h2 class="mt-1 text-lg font-bold"><?= View::e($p['name']) ?></h2>
      <p class="mt-1 text-xs text-stone-600"><?= View::e($p['description'] ?? '') ?></p>
      <div class="mt-4 font-extrabold" style="color: <?= View::e($setup['theme_primary_hex'] ?? '#B05063') ?>;">
        Rp <?= number_format((float)$p['price'], 0, ',', '.') ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>
