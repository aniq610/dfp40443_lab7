<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// LEFT JOIN mengekalkan kategori tanpa peralatan
$rows = $pdo->query(
    'SELECT c.name, COUNT(e.id) AS types, COALESCE(SUM(e.quantity), 0) AS units
     FROM categories c
     LEFT JOIN equipment e ON e.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY units DESC'
)->fetchAll();

// Amali Langkah 5: 5 peralatan paling banyak dipinjam
// Nota: sesuaikan nama jadual/lajur item pinjaman jika skema MK05 anda berbeza (cth: loan_items / qty)
$topBorrowed = [];
$topError = '';

try {
    $topBorrowed = $pdo->query(
        'SELECT e.name, COALESCE(SUM(li.quantity), 0) AS total_borrowed
         FROM equipment e
         LEFT JOIN loan_items li ON li.equipment_id = e.id
         GROUP BY e.id, e.name
         ORDER BY total_borrowed DESC, e.name ASC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $topError = 'Jadual pinjaman (loan_items) belum sepadan dengan skema MK05 anda.';
}

$title = 'Laporan Mengikut Kategori';
require __DIR__ . '/header.php';
?>
<table class="table table-striped mb-5">
    <thead>
        <tr>
            <th>Kategori</th>
            <th>Jenis peralatan</th>
            <th>Jumlah unit</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= escape($row['name']) ?></td>
                <td><?= escape($row['types']) ?></td>
                <td><?= escape($row['units']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h2 class="h5 mb-3">5 Peralatan Paling Banyak Dipinjam</h2>
<?php if ($topError !== ''): ?>
    <div class="alert alert-warning"><?= escape($topError) ?></div>
<?php else: ?>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Peralatan</th>
                <th>Jumlah dipinjam</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($topBorrowed as $row): ?>
                <tr>
                    <td><?= escape($row['name']) ?></td>
                    <td><?= escape($row['total_borrowed']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>