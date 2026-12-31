<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$rows = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$messages = [
    'saved' => 'Kategori telah disimpan.',
    'deleted' => 'Kategori telah dipadam.',
    'in_use' => 'Tidak boleh dipadam: kategori ini masih ada peralatan.',
];
$status = (string) filter_input(INPUT_GET, 'status');
$title = 'Senarai Kategori';
require __DIR__ . '/header.php';
?>
<?php if (isset($messages[$status])): ?>
  <p class="alert alert-info"><?= escape($messages[$status]) ?></p>
<?php endif; ?>
<a href="category_form.php" class="btn btn-primary mb-3">Tambah Kategori</a>
<table class="table">
  <tr><th>Nama</th><th></th></tr>
  <?php foreach ($rows as $row): ?>
    <tr>
      <td><?= escape($row['name']) ?></td>
      <td>
        <form method="post" action="category_delete.php" onsubmit="return confirm('Padam kategori?')">
          <a href="category_form.php?id=<?= (int) $row['id'] ?>">Edit</a>
          <button name="id" value="<?= (int) $row['id'] ?>" class="btn btn-link">Padam</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
<?php require __DIR__ . '/footer.php'; ?>