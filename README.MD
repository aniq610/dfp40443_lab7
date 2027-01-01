# DFP40443 — MK07: Transaksi & Pengoptimuman Pangkalan Data

## Amali Bahagian 4 — Langkah 3: Bukti Fungsi Transaksi (Rollback)

### Langkah ujian yang dilakukan
1. Dalam `loan_service.php` (`createLoan()`), baris `beginTransaction()`, `commit()`, dan `rollBack()` dijadikan komen sementara.
2. Ujian pinjaman serentak dijalankan: **1 unit Arduino Uno** dan **99 unit Kamera DSLR**.
3. Baki peralatan dan bilangan rekod pinjaman disemak sebelum dan selepas ujian.
4. Ketiga-tiga baris transaksi dikembalikan (*uncomment*) semula.

### Perbandingan & Perbezaan
- **Dengan transaksi (aktif):** Apabila baki Kamera DSLR tidak mencukupi dan `DomainException` dilempar, `rollBack()` membatalkan semua perubahan. Baki Arduino Uno, baki Kamera DSLR, dan bilangan baris dalam `loans` **tidak berubah** (sifat *Atomicity*: semua atau tiada).
- **Tanpa transaksi (baris dikomen):** Rekod pinjaman baharu sempat masuk dalam `loans` dan baki **Arduino Uno** berkurang 1 unit sebelum ralat berlaku pada **Kamera DSLR** (baki Kamera DSLR kekal). Data menjadi tidak konsisten kerana tiada pembatalan menyeluruh.

### Bukti tangkapan skrin
- Sebelum ujian: *(masukkan gambar / rujukan)*
- Selepas ujian (dengan transaksi): *(masukkan gambar / rujukan)*
- Selepas ujian (tanpa transaksi): *(masukkan gambar / rujukan)*

---

## Amali Bahagian 4 — Langkah 5: Indeks (`optimise.sql`)

| Pertanyaan `EXPLAIN` | `type` | `key` | Catatan |
| :--- | :--- | :--- | :--- |
| Sebelum indeks (`WHERE name = 'Arduino Uno'`) | *(isi)* | *(isi)* | Tiada indeks digunakan |
| Selepas indeks (`WHERE name = 'Arduino Uno'`) | *(isi)* | `idx_equipment_name` | Carian tepat guna indeks |
| `WHERE name LIKE '%Uno%'` | *(isi)* | *(isi)* | *Wildcard* di awal menghalang penggunaan indeks B-tree secara langsung |