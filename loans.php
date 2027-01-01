<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Gabungkan tiga jadual
$loans = $pdo->query(
    "SELECT l.id, l.borrower_name, l.loan_date, l.returned_at,
            GROUP_CONCAT(CONCAT(e.name, ' x', li.quantity) SEPARATOR ', ') AS items
     FROM loans l
     JOIN loan_items li ON li.loan_id = l.id
     JOIN equipment e ON e.id = li.equipment_id
     GROUP BY l.id, l.borrower_name, l.loan_date, l.returned_at
     ORDER BY l.id DESC
     LIMIT 50"
);

$title = 'Senarai Pinjaman';
require __DIR__ . '/header.php';
?>
<table class="table">
    <tr><th>No.</th><th>Peminjam</th><th>Tarikh</th><th>Peralatan</th><th>Status</th></tr>
    <?php foreach ($loans as $loan): ?>
        <tr>
            <td><?= $loan['id'] ?></td>
            <td><?= escape($loan['borrower_name']) ?></td>
            <td><?= $loan['loan_date'] ?></td>
            <td><?= escape($loan['items']) ?></td>
            <td><?= $loan['returned_at'] === null ? 'Dipinjam' : 'Dipulangkan' ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require __DIR__ . '/footer.php'; ?>

<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/loan_service.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'return_loan') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $loanId = filter_input(INPUT_POST, 'loan_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Sesi borang tidak sah. Sila muat semula halaman.';
    } elseif ($loanId === false || $loanId === null) {
        $error = 'ID pinjaman tidak sah.';
    } else {
        try {
            returnLoan($pdo, (int) $loanId);
            $message = "Pinjaman #{$loanId} berjaya dipulangkan dan baki peralatan telah dikemas kini.";
        } catch (DomainException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $error = 'Ralat memproses pemulangan pinjaman.';
        }
    }
}