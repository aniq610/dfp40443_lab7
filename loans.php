<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/loan_service.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_loan_id'])) {
    $loanId = filter_var($_POST['return_loan_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($loanId === false) {
        $error = 'ID pinjaman tidak sah.';
    } else {
        try {
            returnLoan($pdo, (int) $loanId);
            redirectTo('loans.php?returned=1');
        } catch (DomainException $exception) {
            $error = $exception->getMessage();
        }
    }
}

if (isset($_GET['returned'])) {
    $success = 'Pinjaman berjaya dipulangkan dan baki peralatan telah dikemas kini.';
}

$loans = $pdo->query("
    SELECT
        l.id,
        l.borrower_name,
        l.loan_date,
        l.returned_at,
        GROUP_CONCAT(CONCAT(e.name, 'Arduino Uno x 1', li.quantity) SEPARATOR ', ') AS items
    FROM loans l
    JOIN loan_items li ON li.loan_id = l.id
    JOIN equipment e ON e.id = li.equipment_id
    GROUP BY l.id, l.borrower_name, l.loan_date, l.returned_at
    ORDER BY l.id DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

$title = 'Senarai Pinjaman';
require __DIR__ . '/header.php';
?>

<?php if ($success !== ''): ?>
    <p class="alert alert-success"><?= escape($success) ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="alert alert-danger"><?= escape($error) ?></p>
<?php endif; ?>

<table class="table">
    <tr>
        <th>No.</th>
        <th>Peminjam</th>
        <th>Tarikh</th>
        <th>Peralatan</th>
        <th>Status</th>
        <th>Tindakan</th>
    </tr>
    <?php foreach ($loans as $loan): ?>
        <tr>
            <td><?= (int) $loan['id'] ?></td>
            <td><?= escape($loan['borrower_name']) ?></td>
            <td><?= escape((string) $loan['loan_date']) ?></td>
            <td><?= escape((string) $loan['items']) ?></td>
            <td><?= $loan['returned_at'] === null ? 'Dipinjam' : 'Dipulangkan' ?></td>
            <td>
                <?php if ($loan['returned_at'] === null): ?>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="return_loan_id" value="<?= (int) $loan['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-warning">Pulang</button>
                    </form>
                <?php else: ?>
                    <span class="text-muted">Selesai</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require __DIR__ . '/footer.php'; ?>