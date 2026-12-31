<?php
$menu = [
    'index.php'     => 'Peralatan',
    'loan_form.php' => 'Pinjam',
    'loans.php'     => 'Pinjaman',
    'report.php'    => 'Laporan'
];
$title = $title ?? 'MK06 CRUD';
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= escape($title) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body>
  <nav class="navbar navbar-expand navbar-dark bg-dark">
    <div class="container navbar-nav justify-content-start flex-wrap">
      <?php foreach ($menu as $page => $label): ?>
        <a class="nav-link" href="<?= escape($page) ?>"><?= escape($label) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
  <main class="container py-4">
    <h1 class="h3"><?= escape($title) ?></h1>