<?php

function createLoan(PDO $pdo, string $borrowerName, array $items): int
{
    $pdo->beginTransaction();

    try {
        $stmtLoan = $pdo->prepare(
            'INSERT INTO loans (borrower_name, loan_date) VALUES (:borrower, CURDATE())'
        );
        $stmtLoan->execute([':borrower' => $borrowerName]);
        $loanId = (int) $pdo->lastInsertId();

        $stmtCheck = $pdo->prepare(
            'SELECT quantity FROM equipment WHERE id = :id FOR UPDATE'
        );
        $stmtItem = $pdo->prepare(
            'INSERT INTO loan_items (loan_id, equipment_id, quantity) VALUES (:loan_id, :eq_id, :qty)'
        );
        $stmtDeduct = $pdo->prepare(
            'UPDATE equipment SET quantity = quantity - :qty WHERE id = :id'
        );

        foreach ($items as $equipmentId => $qty) {
            $stmtCheck->execute([':id' => $equipmentId]);
            $currentQty = $stmtCheck->fetchColumn();

            if ($currentQty === false || (int) $currentQty < $qty) {
                throw new DomainException("Baki tidak mencukupi untuk peralatan ID {$equipmentId}.");
            }

            $stmtItem->execute([
                ':loan_id' => $loanId,
                ':eq_id'   => $equipmentId,
                ':qty'     => $qty,
            ]);

            $stmtDeduct->execute([
                ':qty' => $qty,
                ':id'  => $equipmentId,
            ]);
        }

        $pdo->commit();
        return $loanId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function returnLoan(PDO $pdo, int $loanId): void
{
    if ($loanId <= 0) {
        throw new InvalidArgumentException('ID pinjaman tidak sah.');
    }

    $pdo->beginTransaction();

    try {
        $updateLoan = $pdo->prepare(
            'UPDATE loans SET returned_at = NOW() WHERE id = :id AND returned_at IS NULL'
        );
        $updateLoan->execute([':id' => $loanId]);

        if ($updateLoan->rowCount() === 0) {
            throw new DomainException('Pinjaman tidak ditemui atau sudah dipulangkan.');
        }

        $itemsStmt = $pdo->prepare(
            'SELECT equipment_id, quantity FROM loan_items WHERE loan_id = :loan_id'
        );
        $itemsStmt->execute([':loan_id' => $loanId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $restoreQty = $pdo->prepare(
            'UPDATE equipment SET quantity = quantity + :qty WHERE id = :id'
        );

        foreach ($items as $item) {
            $restoreQty->execute([
                ':qty' => (int) $item['quantity'],
                ':id'  => (int) $item['equipment_id'],
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}