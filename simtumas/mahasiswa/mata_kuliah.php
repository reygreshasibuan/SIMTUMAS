<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$mahasiswaId = (int) $_SESSION['mahasiswa_id'];
$namaMahasiswa = $_SESSION['mahasiswa_nama'] ?? 'Mahasiswa';
$error = '';
$nama = '';
$formDariPost = false;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

// Memproses formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'tambah' || $action === 'edit') {
            $formDariPost = true;
            $nama = trim($_POST['nama_mata_kuliah'] ?? '');

            if ($nama === '' || mb_strlen($nama) > 150) {
                $error = 'Nama mata kuliah wajib diisi, maksimal 150 karakter.';
            } elseif ($action === 'tambah') {
                $stmt = $pdo->prepare(
                    'INSERT INTO mata_kuliah
                     (mahasiswa_id, nama_mata_kuliah)
                     VALUES (?, ?)'
                );
                $stmt->execute([$mahasiswaId, $nama]);

                header('Location: mata_kuliah.php?status=tambah');
                exit;
            } else {
                $id = (int) ($_POST['id'] ?? 0);

                $stmt = $pdo->prepare(
                    'UPDATE mata_kuliah
                     SET nama_mata_kuliah = ?
                     WHERE id = ? AND mahasiswa_id = ?'
                );
                $stmt->execute([$nama, $id, $mahasiswaId]);

                header('Location: mata_kuliah.php?status=edit');
                exit;
            }
        } elseif ($action === 'hapus') {
            $id = (int) ($_POST['id'] ?? 0);

            // Jangan hapus mata kuliah jika masih memiliki tugas.
            $cek = $pdo->prepare(
                'SELECT COUNT(*) FROM tugas
                 WHERE mata_kuliah_id = ? AND mahasiswa_id = ?'
            );
            $cek->execute([$id, $mahasiswaId]);

            if ((int) $cek->fetchColumn() > 0) {
                $error = 'Mata kuliah masih memiliki tugas. Hapus atau pindahkan tugas tersebut terlebih dahulu.';
            } else {
                $stmt = $pdo->prepare(
                    'DELETE FROM mata_kuliah
                     WHERE id = ? AND mahasiswa_id = ?'
                );
                $stmt->execute([$id, $mahasiswaId]);

                header('Location: mata_kuliah.php?status=hapus');
                exit;
            }
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Operasi gagal. Silakan periksa data dan coba kembali.';
    }
}

// Mengambil data yang akan diedit
if ($editId > 0) {
    $stmt = $pdo->prepare(
        'SELECT id, nama_mata_kuliah
         FROM mata_kuliah
         WHERE id = ? AND mahasiswa_id = ?'
    );
    $stmt->execute([$editId, $mahasiswaId]);
    $dataEdit = $stmt->fetch();

    if (!$dataEdit) {
        $error = 'Mata kuliah tidak ditemukan.';
        $editId = 0;
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $nama = $dataEdit['nama_mata_kuliah'];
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
    'tambah' => 'Mata kuliah berhasil ditambahkan',
    'edit'   => 'Mata kuliah berhasil diperbarui',
    'hapus'  => 'Mata kuliah berhasil dihapus'
];

// Mengambil data mata kuliah milik mahasiswa yang login
$daftarMataKuliah = [];
if (!$tampilForm && !$halamanSukses) {
    $stmt = $pdo->prepare(
        'SELECT id, nama_mata_kuliah, created_at
         FROM mata_kuliah
         WHERE mahasiswa_id = ?
         ORDER BY nama_mata_kuliah ASC'
    );
    $stmt->execute([$mahasiswaId]);
    $daftarMataKuliah = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mata Kuliah - SIMTUMAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Rajdhani:wght@700&family=Comfortaa:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/halaman.css">
    <link rel="stylesheet" href="../assets/css/animasi.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/animasi.css') ?>">
    <script src="../assets/js/animasi.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/animasi.js') ?>" defer></script>
</head>
<body>
<?php require __DIR__ . '/../includes/topbar.php'; ?>

<?php if ($halamanSukses): ?>
<main class="page halaman halaman-sukses">
    <div class="judul-baris">
        <h1 class="judul-kelola">Kelola mata kuliah anda</h1>
    </div>

    <section class="kartu-sukses" role="status">
        <span><?= e($pesanSukses[$statusUrl]) ?></span>
        <svg class="ikon-sukses" viewBox="0 0 24 24" aria-hidden="true"><path d="M22.70 12.00 L22.36 12.68 L21.52 13.25 L20.65 13.72 L20.21 14.20 L20.35 14.84 L20.87 15.67 L21.31 16.59 L21.27 17.35 L20.63 17.77 L19.62 17.84 L18.63 17.82 L18.01 18.01 L17.82 18.63 L17.84 19.62 L17.77 20.63 L17.35 21.27 L16.59 21.31 L15.67 20.87 L14.84 20.35 L14.20 20.21 L13.72 20.65 L13.25 21.52 L12.68 22.36 L12.00 22.70 L11.32 22.36 L10.75 21.52 L10.28 20.65 L9.80 20.21 L9.16 20.35 L8.33 20.87 L7.41 21.31 L6.65 21.27 L6.23 20.63 L6.16 19.62 L6.18 18.63 L5.99 18.01 L5.37 17.82 L4.38 17.84 L3.37 17.77 L2.73 17.35 L2.69 16.59 L3.13 15.67 L3.65 14.84 L3.79 14.20 L3.35 13.72 L2.48 13.25 L1.64 12.68 L1.30 12.00 L1.64 11.32 L2.48 10.75 L3.35 10.28 L3.79 9.80 L3.65 9.16 L3.13 8.33 L2.69 7.41 L2.73 6.65 L3.37 6.23 L4.38 6.16 L5.37 6.18 L5.99 5.99 L6.18 5.37 L6.16 4.38 L6.23 3.37 L6.65 2.73 L7.41 2.69 L8.33 3.13 L9.16 3.65 L9.80 3.79 L10.28 3.35 L10.75 2.48 L11.32 1.64 L12.00 1.30 L12.68 1.64 L13.25 2.48 L13.72 3.35 L14.20 3.79 L14.84 3.65 L15.67 3.13 L16.59 2.69 L17.35 2.73 L17.77 3.37 L17.84 4.38 L17.82 5.37 L18.01 5.99 L18.63 6.18 L19.62 6.16 L20.63 6.23 L21.27 6.65 L21.31 7.41 L20.87 8.33 L20.35 9.16 L20.21 9.80 L20.65 10.28 L21.52 10.75 L22.36 11.32Z" fill="#16f31d"/><path d="m7.6 12.4 3 3 5.8-6.4" fill="none" stroke="#0b5d1e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </section>

    <div class="aksi-bawah">
        <a class="tombol-biru" href="mata_kuliah.php">Selesai</a>
    </div>
</main>

<?php elseif ($tampilForm): ?>
<main class="page halaman">
    <div class="judul-baris">
        <h1 class="judul-kelola">Kelola mata kuliah anda</h1>
        <a class="link-kembali"
           href="<?= $editId > 0 ? 'mata_kuliah.php' : 'dashboard.php' ?>">Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="peringatan galat" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="kartu-ungu kartu-mk">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editId > 0 ? 'edit' : 'tambah' ?>">
        <?php if ($editId > 0): ?>
            <input type="hidden" name="id" value="<?= (int) $editId ?>">
        <?php endif; ?>

        <label for="nama_mata_kuliah">Tambahkan mata kuliah anda :</label>
        <input class="kolom" type="text" id="nama_mata_kuliah"
               name="nama_mata_kuliah" maxlength="150" required
               value="<?= e($nama) ?>"
               placeholder="Contoh: Pemrograman Web 1">

        <button type="submit" class="tombol-biru">
            <?= $editId > 0 ? 'Simpan perubahan' : 'Tambah Mata Kuliah' ?>
        </button>
    </form>
</main>

<?php else: ?>
<main class="page halaman halaman-daftar">
    <div class="daftar-kepala">
        <div class="banner-daftar"><h1>Daftar mata kuliah anda</h1></div>
        <a class="link-kembali" href="dashboard.php">Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="peringatan galat" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (count($daftarMataKuliah) === 0): ?>
        <p class="kosong">
            Belum ada mata kuliah.
            <a href="mata_kuliah.php?aksi=tambah">Tambahkan mata kuliah pertamamu.</a>
        </p>
    <?php else: ?>
        <table class="tabel-daftar tabel-mk">
            <thead>
                <tr>
                    <th scope="col">No</th>
                    <th scope="col">Mata kuliah</th>
                    <th scope="col" class="kol-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($daftarMataKuliah as $i => $mk): ?>
                <tr>
                    <td data-label="No"><?= $i + 1 ?></td>
                    <td data-label="Mata kuliah"><?= e($mk['nama_mata_kuliah']) ?></td>
                    <td data-label="Aksi" class="kol-aksi">
                        <a class="link-aksi"
                           href="mata_kuliah.php?edit=<?= (int) $mk['id'] ?>">Edit</a>
                        <span class="pemisah">/</span>
                        <form method="POST" class="form-hapus"
                              onsubmit="return confirm('Yakin ingin menghapus mata kuliah ini?')">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= (int) $mk['id'] ?>">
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
<div class="tirai" role="dialog" aria-modal="true" aria-label="Mata kuliah berhasil dihapus">
    <div class="jendela">
        <section class="kartu-sukses" role="status">
            <span><?= e($pesanSukses['hapus']) ?></span>
            <svg class="ikon-sukses" viewBox="0 0 24 24" aria-hidden="true"><path d="M22.70 12.00 L22.36 12.68 L21.52 13.25 L20.65 13.72 L20.21 14.20 L20.35 14.84 L20.87 15.67 L21.31 16.59 L21.27 17.35 L20.63 17.77 L19.62 17.84 L18.63 17.82 L18.01 18.01 L17.82 18.63 L17.84 19.62 L17.77 20.63 L17.35 21.27 L16.59 21.31 L15.67 20.87 L14.84 20.35 L14.20 20.21 L13.72 20.65 L13.25 21.52 L12.68 22.36 L12.00 22.70 L11.32 22.36 L10.75 21.52 L10.28 20.65 L9.80 20.21 L9.16 20.35 L8.33 20.87 L7.41 21.31 L6.65 21.27 L6.23 20.63 L6.16 19.62 L6.18 18.63 L5.99 18.01 L5.37 17.82 L4.38 17.84 L3.37 17.77 L2.73 17.35 L2.69 16.59 L3.13 15.67 L3.65 14.84 L3.79 14.20 L3.35 13.72 L2.48 13.25 L1.64 12.68 L1.30 12.00 L1.64 11.32 L2.48 10.75 L3.35 10.28 L3.79 9.80 L3.65 9.16 L3.13 8.33 L2.69 7.41 L2.73 6.65 L3.37 6.23 L4.38 6.16 L5.37 6.18 L5.99 5.99 L6.18 5.37 L6.16 4.38 L6.23 3.37 L6.65 2.73 L7.41 2.69 L8.33 3.13 L9.16 3.65 L9.80 3.79 L10.28 3.35 L10.75 2.48 L11.32 1.64 L12.00 1.30 L12.68 1.64 L13.25 2.48 L13.72 3.35 L14.20 3.79 L14.84 3.65 L15.67 3.13 L16.59 2.69 L17.35 2.73 L17.77 3.37 L17.84 4.38 L17.82 5.37 L18.01 5.99 L18.63 6.18 L19.62 6.16 L20.63 6.23 L21.27 6.65 L21.31 7.41 L20.87 8.33 L20.35 9.16 L20.21 9.80 L20.65 10.28 L21.52 10.75 L22.36 11.32Z" fill="#16f31d"/><path d="m7.6 12.4 3 3 5.8-6.4" fill="none" stroke="#0b5d1e" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </section>
        <div class="aksi-bawah">
            <a class="tombol-biru" id="tombolSelesai" href="mata_kuliah.php">Selesai</a>
        </div>
    </div>
</div>
<script>
    document.getElementById('tombolSelesai').focus();
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { window.location.href = 'mata_kuliah.php'; }
    });
</script>
<?php endif; ?>
<?php endif; ?>

</body>
</html>