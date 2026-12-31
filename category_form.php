<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$id = (int) filter_input(INPUT_GET, 'id');
$name = '';
$error = '';

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $cat = $stmt->fetch();
    if (!$cat) {
        redirectTo('categories.php');
    }
    $name = $cat['name'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) filter_input(INPUT_POST, 'name'));
    if ($name === '') {
        $error = 'Masukkan nama kategori.';
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
                $stmt->execute([$name, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
                $stmt->execute([$name]);
            }
            redirectTo('categories.php?status=saved');
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = ($e->errorInfo[1] ?? null) === 1062
                ? 'Nama kategori ini telah digunakan.'
                : 'Kategori tidak dapat disimpan.';
        }
    }
}

$title = $id > 0 ? 'Kemas Kini Kategori' : 'Tambah Kategori';
require __DIR__ . '/header.php';
?>
<?php if ($error !== ''): ?>
  <p class="alert alert-danger"><?= escape($error) ?></p>
<?php endif; ?>
<form method="post" class="col-md-6">
  <label class="form-label" for="name">Nama Kategori</label>
  <input class="form-control mb-3" id="name" name="name" maxlength="100" value="<?= escape($name) ?>">
  <button class="btn btn-primary">Simpan</button>
</form>
<?php require __DIR__ . '/footer.php'; ?>