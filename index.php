<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Read: JOIN, WHERE dan ORDER BY
$keyword = trim((string) filter_input(INPUT_GET, 'q'));
$query = $pdo->prepare(
    'SELECT e.id, e.code, e.name, e.quantity, c.name AS category
     FROM equipment e
     JOIN categories c ON c.id = e.category_id
     WHERE e.name LIKE ? OR c.name LIKE ?
     ORDER BY e.name'
);
$query->execute(["%$keyword%", "%$keyword%"]);
$items = $query->fetchAll();

$messages = [
    'saved'   => 'Rekod telah disimpan.',
    'deleted' => 'Rekod telah dipadam.',
    'in_use'  => 'Tidak boleh dipadam: peralatan ini ada rekod pinjaman.',
];
$status = (string) filter_input(INPUT_GET, 'status');

$title = 'Senarai Peralatan';
require __DIR__ . '/header.php';
?>
<?php if (isset($messages[$status])): ?>
    <div class="alert alert-info"><?= escape($messages[$status]) ?></div>
<?php endif; ?>

<form class="d-flex gap-2 mb-3" method="get">
    <input name="q" class="form-control" placeholder="Cari" value="<?= escape($keyword) ?>">
    <button class="btn btn-secondary">Cari</button>
    <a href="form.php" class="btn btn-primary">Tambah</a>
</form>

<table class="table table-striped">
    <thead>
        <tr>
            <th>Kod</th>
            <th>Nama</th>
            <th>Kategori</th>
            <th>Baki</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= escape($item['code']) ?></td>
                <td><?= escape($item['name']) ?></td>
                <td><?= escape($item['category']) ?></td>
                <td><?= escape($item['quantity']) ?></td>
                <td class="text-end">
                    <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Padam?')">
                        <a href="form.php?id=<?= (int) $item['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                        <button name="id" value="<?= (int) $item['id'] ?>" class="btn btn-sm btn-outline-danger">Padam</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/footer.php'; ?>