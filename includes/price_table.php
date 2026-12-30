<?php $prices = $prices ?? []; ?>
<div class="table-responsive panel p-0 overflow-hidden">
<table class="table table-hover align-middle mb-0">
  <thead>
    <tr>
      <th>Product</th>
      <th>Market</th>
      <th>Price</th>
      <th>Unit</th>
      <th>Recorded</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($prices as $row): ?>
    <tr>
      <td><strong><?= e($row['product']) ?></strong></td>
      <td><?= e($row['market']) ?><?php if (!empty($row['location'])): ?><div class="small text-muted"><?= e($row['location']) ?></div><?php endif; ?></td>
      <td class="price"><?= e(money((float) $row['price'])) ?></td>
      <td><?= e(unit_label($row['unit'])) ?></td>
      <td><?= e($row['recorded_date']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$prices): ?>
    <tr><td colspan="5" class="text-center text-muted py-4">No market prices found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>
