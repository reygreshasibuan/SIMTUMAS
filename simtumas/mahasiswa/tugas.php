<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$mahasiswaId = (int) $_SESSION['mahasiswa_id'];
$namaMahasiswa = $_SESSION['mahasiswa_nama'] ?? 'Mahasiswa';
$error = '';
$formDariPost = false;
$langkahAwal = 1; // 1 = data tugas, 2 = tanggal & status

$statuses = [
    'belum dikerjakan',
    'sedang dikerjakan',
    'selesai'
];

$namaTugas = '';
$mataKuliahId = 0;
$deskripsi = '';
$tanggalPemberian = date('Y-m-d');
$tenggatWaktu = '';
$status = 'belum dikerjakan';

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$cari = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

// Mengambil mata kuliah milik mahasiswa yang sedang login.
$stmt = $pdo->prepare(
    'SELECT id, nama_mata_kuliah
     FROM mata_kuliah
     WHERE mahasiswa_id = ?
     ORDER BY nama_mata_kuliah ASC'
);
$stmt->execute([$mahasiswaId]);
$mataKuliah = $stmt->fetchAll();

// Memproses formulir.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'tambah' || $action === 'edit') {
            $formDariPost = true;
            $namaTugas = trim($_POST['nama_tugas'] ?? '');
            $mataKuliahId = (int) ($_POST['mata_kuliah_id'] ?? 0);
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $tanggalPemberian = $_POST['tanggal_pemberian'] ?? '';
            $tenggatWaktu = $_POST['tenggat_waktu'] ?? '';
            $status = $_POST['status'] ?? 'belum dikerjakan';

            // Memastikan mata kuliah memang milik pengguna.
            $cekMK = $pdo->prepare(
                'SELECT id FROM mata_kuliah
                 WHERE id = ? AND mahasiswa_id = ?'
            );
            $cekMK->execute([$mataKuliahId, $mahasiswaId]);
            $mkValid = $cekMK->fetch();

            // Validasi format tanggal.
            $tanggalValid = false;
            $tgl = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalPemberian);
            if ($tgl && $tgl->format('Y-m-d') === $tanggalPemberian) {
                $tanggalValid = true;
            }

            // Validasi format tenggat dari input datetime-local.
            $tenggatValid = false;
            $deadline = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $tenggatWaktu);
            if ($deadline && $deadline->format('Y-m-d\TH:i') === $tenggatWaktu) {
                $tenggatValid = true;
            }

            if ($namaTugas === '' || mb_strlen($namaTugas) > 200) {
                $error = 'Nama tugas wajib diisi dan maksimal 200 karakter.';
            } elseif (mb_strlen($deskripsi) > 10000) {
                $error = 'Deskripsi terlalu panjang.';
            } elseif (!$mkValid) {
                $error = 'Pilih mata kuliah yang valid.';
            } elseif (!$tanggalValid || !$tenggatValid) {
                $error = 'Format tanggal atau tenggat waktu tidak valid.';
                $langkahAwal = 2;
            } elseif ($deadline < $tgl) {
                $error = 'Tenggat waktu tidak boleh sebelum tanggal pemberian.';
                $langkahAwal = 2;
            } elseif (!in_array($status, $statuses, true)) {
                $error = 'Status tugas tidak valid.';
                $langkahAwal = 2;
            } else {
                $deadlineSql = $deadline->format('Y-m-d H:i:s');

                if ($action === 'tambah') {
                    $stmt = $pdo->prepare(
                        'INSERT INTO tugas
                         (mahasiswa_id, mata_kuliah_id, nama_tugas,
                          deskripsi, tanggal_pemberian,
                          tenggat_waktu, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $mahasiswaId, $mataKuliahId, $namaTugas, $deskripsi,
                        $tanggalPemberian, $deadlineSql, $status
                    ]);

                    header('Location: tugas.php?status=tambah');
                    exit;
                }

                $id = (int) ($_POST['id'] ?? 0);

                $stmt = $pdo->prepare(
                    'UPDATE tugas
                     SET mata_kuliah_id = ?,
                         nama_tugas = ?,
                         deskripsi = ?,
                         tanggal_pemberian = ?,
                         tenggat_waktu = ?,
                         status = ?
                     WHERE id = ? AND mahasiswa_id = ?'
                );
                $stmt->execute([
                    $mataKuliahId, $namaTugas, $deskripsi, $tanggalPemberian,
                    $deadlineSql, $status, $id, $mahasiswaId
                ]);

                header('Location: tugas.php?status=edit');
                exit;
            }
        } elseif ($action === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);

            $stmt = $pdo->prepare(
                'DELETE FROM tugas
                 WHERE id = ? AND mahasiswa_id = ?'
            );
            $stmt->execute([$id, $mahasiswaId]);

            header('Location: tugas.php?status=hapus');
            exit;
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Operasi gagal. Periksa data atau coba kembali.';
    }
}

// Mengambil data tugas untuk diedit.
if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT *
         FROM tugas
         WHERE id = ? AND mahasiswa_id = ?'
    );
    $stmt->execute([$editId, $mahasiswaId]);
    $dataEdit = $stmt->fetch();

    if (!$dataEdit) {
        $error = 'Tugas tidak ditemukan atau bukan milik akunmu.';
        $editId = 0;
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $namaTugas = $dataEdit['nama_tugas'];
        $mataKuliahId = (int) $dataEdit['mata_kuliah_id'];
        $deskripsi = $dataEdit['deskripsi'] ?? '';
        $tanggalPemberian = $dataEdit['tanggal_pemberian'];
        $tenggatWaktu = date('Y-m-d\TH:i', strtotime($dataEdit['tenggat_waktu']));
        $status = $dataEdit['status'];
    }
}

// Menentukan tampilan: form, sukses (tambah/edit), atau daftar.
$tampilForm = $formDariPost
    || $editId > 0
    || ($_GET['aksi'] ?? '') === 'tambah';

$statusUrl = $_GET['status'] ?? '';
$halamanSukses = !$tampilForm && in_array($statusUrl, ['tambah', 'edit'], true);
$hapusBerhasil = !$tampilForm && $statusUrl === 'hapus';

$pesanSukses = [
    'tambah' => 'Tugas berhasil ditambahkan',
    'edit'   => 'Tugas berhasil diperbarui',
    'hapus'  => 'Tugas berhasil dihapus'
];

// Mengambil daftar tugas (dengan pencarian opsional).
$daftarTugas = [];
if (!$tampilForm && !$halamanSukses) {
    $sql = "SELECT t.*, m.nama_mata_kuliah
            FROM tugas t
            INNER JOIN mata_kuliah m
               ON m.id = t.mata_kuliah_id
              AND m.mahasiswa_id = t.mahasiswa_id
            WHERE t.mahasiswa_id = ?";
    $params = [$mahasiswaId];

    if ($cari !== '') {
        $sql .= " AND (t.nama_tugas LIKE ? OR m.nama_mata_kuliah LIKE ?)";
        $like = '%' . addcslashes($cari, '%_\\') . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= " ORDER BY CASE WHEN t.status = 'selesai' THEN 1 ELSE 0 END,
                       t.tenggat_waktu ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $daftarTugas = $stmt->fetchAll();
}

$nilaiCari = $cari;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas - SIMTUMAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Rajdhani:wght@700&family=Comfortaa:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/halaman.css">
    <noscript>
        <style>.langkah[hidden]{display:block!important}#btnLanjut{display:none}</style>
    </noscript>
    <link rel="stylesheet" href="../assets/css/animasi.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/animasi.css') ?>">
    <script src="../assets/js/animasi.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/animasi.js') ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../includes/topbar.php'; ?>

<?php if ($halamanSukses): ?>
<main class="page halaman halaman-sukses">
    <div class="judul-baris">
        <h1 class="judul-kelola">Kelola tugas anda</h1>
    </div>

    <section class="kartu-sukses" role="status">
        <span><?= e($pesanSukses[$statusUrl]) ?></span>
        <svg class="ikon-sukses" viewBox="0 0 24 24" aria-hidden="true"><path d="M22.70 12.00 L22.36 12.68 L21.52 13.25 L20.65 13.72 L20.21 14.20 L20.35 14.84 L20.87 15.67 L21.31 16.59 L21.27 17.35 L20.63 17.77 L19.62 17.84 L18.63 17.82 L18.01 18.01 L17.82 18.63 L17.84 19.62 L17.77 20.63 L17.35 21.27 L16.59 21.31 L15.67 20.87 L14.84 20.35 L14.20 20.21 L13.72 20.65 L13.25 21.52 L12.68 22.36 L12.00 22.70 L11.32 22.36 L10.75 21.52 L10.28 20.65 L9.80 20.21 L9.16 20.35 L8.33 20.87 L7.41 21.31 L6.65 21.27 L6.23 20.63 L6.16 19.62 L6.18 18.63 L5.99 18.01 L5.37 17.82 L4.38 17.84 L3.37 17.77 L2.73 17.35 L2.69 16.59 L3.13 15.67 L3.65 14.84 L3.79 14.20 L3.35 13.72 L2.48 13.25 L1.64 12.68 L1.30 12.00 L1.64 11.32 L2.48 10.75 L3.35 10.28 L3.79 9.80 L3.65 9.16 L3.13 8.33 L2.69 7.41 L2.73 6.65 L3.37 6.23 L4.38 6.16 L5.37 6.18 L5.99 5.99 L6.18 5.37 L6.16 4.38 L6.23 3.37 L6.65 2.73 L7.41 2.69 L8.33 3.13 L9.16 3.65 L9.80 3.79 L10.28 3.35 L10.75 2.48 L11.32 1.64 L12.00 1.30 L12.68 1.64 L13.25 2.48 L13.72 3.35 L14.20 3.79 L14.84 3.65 L15.67 3.13 L16.59 2.69 L17.35 2.73 L17.77 3.37 L17.84 4.38 L17.82 5.37 L18.01 5.99 L18.63 6.18 L19.62 6.16 L20.63 6.23 L21.27 6.65 L21.31 7.41 L20.87 8.33 L20.35 9.16 L20.21 9.80 L20.65 10.28 L21.52 10.75 L22.36 11.32Z" fill="#16f31d"/><path d="m7.6 12.4 3 3 5.8-6.4" fill="none" stroke="#0b5d1e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </section>

    <div class="aksi-bawah">
        <a class="tombol-biru" href="tugas.php">Selesai</a>
    </div>
</main>

<?php elseif ($tampilForm): ?>
<main class="page halaman">
    <div class="judul-baris">
        <h1 class="judul-kelola">Kelola tugas anda</h1>
        <a class="link-kembali" id="linkKembali"
           href="<?= $editId > 0 ? 'tugas.php' : 'dashboard.php' ?>">Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="peringatan galat" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (count($mataKuliah) === 0): ?>
        <div class="peringatan galat">
            Kamu belum memiliki mata kuliah.
            <a href="mata_kuliah.php?aksi=tambah">Tambahkan mata kuliah terlebih dahulu.</a>
        </div>
    <?php else: ?>
    <form method="POST" class="kartu-ungu" id="formTugas"
          data-langkah="<?= (int) $langkahAwal ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editId > 0 ? 'edit' : 'tambah' ?>">
        <?php if ($editId > 0): ?>
            <input type="hidden" name="id" value="<?= (int) $editId ?>">
        <?php endif; ?>

        <!-- Langkah 1: mata kuliah, nama, deskripsi -->
        <div class="langkah" id="langkah1" <?= $langkahAwal === 1 ? '' : 'hidden' ?>>
            <div class="isi">
                <label for="mata_kuliah_id">Pilih mata kuliah :</label>
                <div class="pilihan">
                    <select class="kolom" id="mata_kuliah_id" name="mata_kuliah_id" required>
                        <option value="">-- Pilih mata kuliah --</option>
                        <?php foreach ($mataKuliah as $mk): ?>
                            <option value="<?= (int) $mk['id'] ?>"
                                <?= $mataKuliahId === (int) $mk['id'] ? 'selected' : '' ?>>
                                <?= e($mk['nama_mata_kuliah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label for="nama_tugas">Nama tugas :</label>
                <input class="kolom" type="text" id="nama_tugas" name="nama_tugas"
                       maxlength="200" required value="<?= e($namaTugas) ?>"
                       placeholder="Contoh: Makalah Pemrograman Web">

                <label for="deskripsi">Deskripsi tugas :</label>
                <textarea class="kolom" id="deskripsi" name="deskripsi"
                          maxlength="10000"
                          placeholder="Keterangan atau instruksi tugas"><?= e($deskripsi) ?></textarea>
            </div>
            <button type="button" class="tombol-biru" id="btnLanjut">Lanjutkan</button>
        </div>

        <!-- Langkah 2: tanggal, deadline, status -->
        <div class="langkah" id="langkah2" <?= $langkahAwal === 2 ? '' : 'hidden' ?>>
            <div class="isi">
                <label for="tanggal_pemberian">Tanggal diberikan :</label>
                <input class="kolom" type="date" id="tanggal_pemberian"
                       name="tanggal_pemberian" required
                       value="<?= e($tanggalPemberian) ?>">

                <label for="tenggat_waktu">Deadline :</label>
                <input class="kolom" type="datetime-local" id="tenggat_waktu"
                       name="tenggat_waktu" required
                       value="<?= e($tenggatWaktu) ?>">

                <label for="status">Status pengerjaan</label>
                <div class="pilihan">
                    <select class="kolom" id="status" name="status" required>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                                <?= e(ucfirst($s)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="tombol-biru">
                <?= $editId > 0 ? 'Simpan perubahan' : 'Tambah tugas' ?>
            </button>
        </div>
    </form>

    <script>
    (function () {
        var form = document.getElementById('formTugas');
        var l1 = document.getElementById('langkah1');
        var l2 = document.getElementById('langkah2');
        var lanjut = document.getElementById('btnLanjut');
        var kembali = document.getElementById('linkKembali');

        function tampil(n, fokus) {
            l1.hidden = (n !== 1);
            l2.hidden = (n !== 2);
            if (fokus) {
                (n === 1 ? form.elements['mata_kuliah_id'] : form.elements['tanggal_pemberian']).focus();
            }
        }

        tampil(parseInt(form.getAttribute('data-langkah'), 10) || 1, false);

        lanjut.addEventListener('click', function () {
            var wajib = [form.elements['mata_kuliah_id'], form.elements['nama_tugas']];
            for (var i = 0; i < wajib.length; i++) {
                if (!wajib[i].checkValidity()) { wajib[i].reportValidity(); return; }
            }
            tampil(2, true);
        });

        // "Kembali" pada langkah 2 membawa ke langkah 1.
        kembali.addEventListener('click', function (e) {
            if (!l2.hidden) { e.preventDefault(); tampil(1, true); }
        });
    })();
    </script>
    <?php endif; ?>
</main>

<?php else: ?>
<main class="page halaman halaman-daftar">
    <div class="daftar-kepala">
        <div class="banner-daftar lebar-tugas"><h1>Daftar tugas anda</h1></div>
        <a class="link-kembali" href="dashboard.php">Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="peringatan galat" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($cari !== ''): ?>
        <p class="info-cari">
            Hasil pencarian untuk &ldquo;<?= e($cari) ?>&rdquo;.
            <a href="tugas.php">Tampilkan semua</a>
        </p>
    <?php endif; ?>

    <?php if (count($daftarTugas) === 0): ?>
        <p class="kosong">
            <?php if ($cari !== ''): ?>
                Tidak ada tugas yang cocok dengan pencarianmu.
            <?php else: ?>
                Belum ada tugas.
                <a href="tugas.php?aksi=tambah">Tambahkan tugas pertamamu.</a>
            <?php endif; ?>
        </p>
    <?php else: ?>
        <table class="tabel-daftar tabel-tugas">
            <thead>
                <tr>
                    <th scope="col">Tugas</th>
                    <th scope="col">Mata kuliah</th>
                    <th scope="col">Deadline</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="kol-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($daftarTugas as $t): ?>
                <?php
                $terlambat = $t['status'] !== 'selesai'
                    && strtotime($t['tenggat_waktu']) < time();
                ?>
                <tr>
                    <td data-label="Tugas">
                        <div>
                            <?= e($t['nama_tugas']) ?>
                            <?php if (!empty($t['deskripsi'])): ?>
                                <div class="deskripsi-kecil"><?= nl2br(e($t['deskripsi'])) ?></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td data-label="Mata kuliah"><?= e($t['nama_mata_kuliah']) ?></td>
                    <td data-label="Deadline">
                        <div>
                            <?= e(date('d-m-Y H:i', strtotime($t['tenggat_waktu']))) ?>
                            <?php if ($terlambat): ?>
                                <span class="label-telat">Terlambat</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td data-label="Status"><?= e(ucfirst($t['status'])) ?></td>
                    <td data-label="Aksi" class="kol-aksi">
                        <a class="link-aksi" href="tugas.php?edit=<?= (int) $t['id'] ?>">Edit</a>
                        <span class="pemisah">/</span>
                        <form method="POST" class="form-hapus"
                              onsubmit="return confirm('Yakin ingin menghapus tugas ini?')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button type="submit" class="link-aksi">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<?php if ($hapusBerhasil): ?>
<div class="tirai" role="dialog" aria-modal="true" aria-label="Tugas berhasil dihapus">
    <div class="jendela">
        <section class="kartu-sukses" role="status">
            <span><?= e($pesanSukses['hapus']) ?></span>
            <svg class="ikon-sukses" viewBox="0 0 24 24" aria-hidden="true"><path d="M22.70 12.00 L22.36 12.68 L21.52 13.25 L20.65 13.72 L20.21 14.20 L20.35 14.84 L20.87 15.67 L21.31 16.59 L21.27 17.35 L20.63 17.77 L19.62 17.84 L18.63 17.82 L18.01 18.01 L17.82 18.63 L17.84 19.62 L17.77 20.63 L17.35 21.27 L16.59 21.31 L15.67 20.87 L14.84 20.35 L14.20 20.21 L13.72 20.65 L13.25 21.52 L12.68 22.36 L12.00 22.70 L11.32 22.36 L10.75 21.52 L10.28 20.65 L9.80 20.21 L9.16 20.35 L8.33 20.87 L7.41 21.31 L6.65 21.27 L6.23 20.63 L6.16 19.62 L6.18 18.63 L5.99 18.01 L5.37 17.82 L4.38 17.84 L3.37 17.77 L2.73 17.35 L2.69 16.59 L3.13 15.67 L3.65 14.84 L3.79 14.20 L3.35 13.72 L2.48 13.25 L1.64 12.68 L1.30 12.00 L1.64 11.32 L2.48 10.75 L3.35 10.28 L3.79 9.80 L3.65 9.16 L3.13 8.33 L2.69 7.41 L2.73 6.65 L3.37 6.23 L4.38 6.16 L5.37 6.18 L5.99 5.99 L6.18 5.37 L6.16 4.38 L6.23 3.37 L6.65 2.73 L7.41 2.69 L8.33 3.13 L9.16 3.65 L9.80 3.79 L10.28 3.35 L10.75 2.48 L11.32 1.64 L12.00 1.30 L12.68 1.64 L13.25 2.48 L13.72 3.35 L14.20 3.79 L14.84 3.65 L15.67 3.13 L16.59 2.69 L17.35 2.73 L17.77 3.37 L17.84 4.38 L17.82 5.37 L18.01 5.99 L18.63 6.18 L19.62 6.16 L20.63 6.23 L21.27 6.65 L21.31 7.41 L20.87 8.33 L20.35 9.16 L20.21 9.80 L20.65 10.28 L21.52 10.75 L22.36 11.32Z" fill="#16f31d"/><path d="m7.6 12.4 3 3 5.8-6.4" fill="none" stroke="#0b5d1e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </section>
        <div class="aksi-bawah">
            <a class="tombol-biru" id="tombolSelesai" href="tugas.php">Selesai</a>
        </div>
    </div>
</div>
<script>
    document.getElementById('tombolSelesai').focus();
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { window.location.href = 'tugas.php'; }
    });
</script>
<?php endif; ?>
<?php endif; ?>

</body>
</html>