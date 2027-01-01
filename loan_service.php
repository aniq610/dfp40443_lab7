<?php

declare(strict_types=1);

/**
 * Simpan pinjaman dan tolak baki peralatan dalam SATU transaksi.
 *
 * @param array<int, int> $items [equipment_id => quantity]
 */
function createLoan(PDO $pdo, string $borrower, array $items): int
{
    $borrower = trim($borrower);
    if ($borrower === '') {
        throw new InvalidArgumentException('Nama peminjam tidak boleh kosong.');
    }

    if ($items === []) {
        throw new InvalidArgumentException('Pilih sekurang-kurangnya satu peralatan.');
    }

    // Gabungkan ID peralatan yang sama supaya urutan kemas kini konsisten & elak deadlock
    $mergedItems = [];
    foreach ($items as $equipmentId => $quantity) {
        $eqId = (int) $equipmentId;
        $qty = (int) $quantity;

        if ($eqId <= 0 || $qty <= 0) {
            throw new InvalidArgumentException('ID peralatan atau kuantiti tidak sah.');
        }

        $mergedItems[$eqId] = ($mergedItems[$eqId] ?? 0) + $qty;
    }
    ksort($mergedItems);

    $pdo->beginTransaction();

    try {
        $insertLoan = $pdo->prepare(
            'INSERT INTO loans (borrower_name, loan_date) VALUES (:borrower, CURDATE())'
        );
        $insertLoan->execute([':borrower' => $borrower]);
        $loanId = (int) $pdo->lastInsertId();

        $reduceStock = $pdo->prepare(
            'UPDATE equipment
             SET quantity = quantity - :qty
             WHERE id = :id AND quantity >= :qty_check'
        );

        $insertItem = $pdo->prepare(
            'INSERT INTO loan_items (loan_id, equipment_id, quantity)
             VALUES (:loan_id, :equipment_id, :quantity)'
        );

        foreach ($mergedItems as $equipmentId => $quantity) {
            $reduceStock->execute([
                ':qty'       => $quantity,
                ':id'        => $equipmentId,
                ':qty_check' => $quantity,
            ]);

            if ($reduceStock->rowCount() === 0) {
                throw new DomainException("Baki peralatan ID {$equipmentId} tidak mencukupi.");
            }

            $insertItem->execute([
                ':loan_id'      => $loanId,
                ':equipment_id' => $equipmentId,
                ':quantity'     => $quantity,
            ]);
        }

        $pdo->commit();
        return $loanId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/**
 * Pulangkan pinjaman: tetapkan returned_at dan kembalikan baki peralatan dalam SATU transaksi.
 */
function returnLoan(PDO $pdo, int $loanId): void
{
    if ($loanId <= 0) {
        throw new InvalidArgumentException('ID pinjaman tidak sah.');
    }

    $pdo->beginTransaction();

    try {
        // Semak & kunci rekod pinjaman aktif terlebih dahulu
        $lockLoan = $pdo->prepare(
            'SELECT id, returned_at FROM loans WHERE id = :id FOR UPDATE'
        );
        $lockLoan->execute([':id' => $loanId]);
        $loan = $lockLoan->fetch(PDO::FETCH_ASSOC);

        if (!$loan) {
            throw new DomainException('Rekod pinjaman tidak ditemui.');
        }

        if ($loan['returned_at'] !== null) {
            throw new DomainException('Pinjaman ini sudah dipulangkan.');
        }

        $selectItems = $pdo->prepare(
            'SELECT equipment_id, quantity
             FROM loan_items
             WHERE loan_id = :loan_id
             ORDER BY equipment_id ASC'
        );
        $selectItems->execute([':loan_id' => $loanId]);
        $items = $selectItems->fetchAll(PDO::FETCH_ASSOC);

        $restoreStock = $pdo->prepare(
            'UPDATE equipment
             SET quantity = quantity + :qty
             WHERE id = :id'
        );

        foreach ($items as $row) {
            $restoreStock->execute([
                ':qty' => (int) $row['quantity'],
                ':id'  => (int) $row['equipment_id'],
            ]);
        }

        $markReturned = $pdo->prepare(
            'UPDATE loans
             SET returned_at = NOW()
             WHERE id = :id AND returned_at IS NULL'
        );
        $markReturned->execute([':id' => $loanId]);

        if ($markReturned->rowCount() === 0) {
            throw new DomainException('Pinjaman gagal dikemas kini.');
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}
```[cite: 2, 4, 9]

Apa yang dikemas kini berbanding versi awal:
* Gabung & susun (`ksort` / `ORDER BY equipment_id ASC`) item pinjaman untuk kurangkan risiko *deadlock*[cite: 2, 4].
* Guna *named placeholders* (`:id`, `:qty`, dll.) supaya lebih jelas dibaca[cite: 19].
* Dalam `returnLoan()`, guna `SELECT ... FOR UPDATE` untuk asingkan kes "ID tidak wujud" vs "sudah dipulangkan" dengan mesej ralat yang tepat[cite: 2, 9].