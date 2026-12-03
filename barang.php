<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Barang.php';
require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);
$kategori = new KategoriBarang($db);

// Membuat kode barang otomatis dan memastikan kode belum dipakai.
function generateKodeBarang(PDO $db) {
    do {
        $kode = 'BRG' . date('ymd') . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $cek = $db->prepare('SELECT COUNT(*) FROM barang WHERE kode_barang = :kode');
        $cek->execute([':kode' => $kode]);
    } while ((int) $cek->fetchColumn() > 0);

    return $kode;
}

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $barang->kode_barang = sanitizeInput($_POST['kode_barang']);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->create()) {
                    $message = 'Data barang berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan data barang!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $barang->id = sanitizeInput($_POST['id']);
                $barang->kode_barang = sanitizeInput($_POST['kode_barang']);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->update()) {
                    $message = 'Data barang berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui data barang!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $barang->id = sanitizeInput($_POST['id']);
                if ($barang->delete()) {
                    $message = 'Data barang berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus data barang!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Ambil data barang untuk tabel dan sumber saran otomatis pada form.
$stmt = $barang->readAll();
$barang_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil kategori dari database untuk dropdown.
$kategori_stmt = $kategori->readAll();

// Ambil nilai yang pernah digunakan agar browser dapat menampilkan saran.
$saran_stmt = $db->query("SELECT nama_barang, satuan, harga_beli, harga_jual, diskon, stok, stok_minimum FROM barang");
$saran_barang = $saran_stmt->fetchAll(PDO::FETCH_ASSOC);
$daftar_saran = [
    'nama_barang' => [], 'satuan' => [], 'harga_beli' => [], 'harga_jual' => [],
    'diskon' => [], 'stok' => [], 'stok_minimum' => []
];
foreach ($saran_barang as $item) {
    foreach ($daftar_saran as $field => $_) {
        if (isset($item[$field]) && $item[$field] !== '' && $item[$field] !== null) {
            $daftar_saran[$field][] = (string) $item[$field];
        }
    }
}
foreach ($daftar_saran as $field => $values) {
    $daftar_saran[$field] = array_values(array_unique($values));
    sort($daftar_saran[$field], SORT_NATURAL);
}

$kode_barang_baru = generateKodeBarang($db);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data barang - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .form-help { display: block; margin-top: 6px; color: #6b7280; font-size: 12px; line-height: 1.5; }
        input[readonly] { background: #f3f4f6; color: #4b5563; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <h1>Data barang</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <!-- Add barang Form -->
                <div class="form-container">
                    <h2>Tambah barang Baru</h2>
                    <p class="form-help">Beberapa kolom menyediakan saran dari data yang sudah tersimpan. Pilih saran atau masukkan nilai baru sesuai barang yang akan didaftarkan.</p>
                    <form method="POST" id="addBarangForm">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kode_barang">Kode barang</label>
                                <input type="text" id="kode_barang" name="kode_barang" value="<?php echo htmlspecialchars($kode_barang_baru, ENT_QUOTES, 'UTF-8'); ?>" readonly required>
                                <small class="form-help">Kode dibuat otomatis oleh sistem.</small>
                            </div>
                            <div class="form-group">
                                <label for="nama_barang">Nama barang</label>
                                <input type="text" id="nama_barang" name="nama_barang" list="saran_nama_barang" autocomplete="off" required placeholder="Ketik atau pilih nama barang">
                                <datalist id="saran_nama_barang">
                                    <?php foreach ($daftar_saran['nama_barang'] as $saran): ?>
                                        <option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="kategori_id">Kategori</label>
                                <select id="kategori_id" name="kategori_id" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_kategori']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="satuan">Satuan</label>
                                <input type="text" id="satuan" name="satuan" list="saran_satuan" autocomplete="off" required placeholder="Pilih atau ketik satuan">
                                <datalist id="saran_satuan">
                                    <?php foreach (array_unique(array_merge(['pcs', 'pack', 'box', 'botol', 'dus', 'kg', 'gram', 'liter', 'sachet', 'roll', 'set'], $daftar_saran['satuan'])) as $saran): ?>
                                        <option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="harga_beli">Harga Beli</label>
                                <input type="number" id="harga_beli" name="harga_beli" list="saran_harga_beli" required min="0" step="100" placeholder="Masukkan harga beli"><datalist id="saran_harga_beli"><?php foreach ($daftar_saran['harga_beli'] as $saran): ?><option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                            <div class="form-group">
                                <label for="harga_jual">Harga Jual</label>
                                <input type="number" id="harga_jual" name="harga_jual" list="saran_harga_jual" required min="0" step="100" placeholder="Masukkan harga jual"><datalist id="saran_harga_jual"><?php foreach ($daftar_saran['harga_jual'] as $saran): ?><option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="diskon">Diskon Default (Rp)</label>
                                <input type="number" id="diskon" name="diskon" list="saran_diskon" min="0" step="100" value="0"><datalist id="saran_diskon"><?php foreach ($daftar_saran['diskon'] as $saran): ?><option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="stok">Stok</label>
                                <input type="number" id="stok" name="stok" list="saran_stok" required min="0" value="0"><datalist id="saran_stok"><?php foreach ($daftar_saran['stok'] as $saran): ?><option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                            <div class="form-group">
                                <label for="stok_minimum">Stok Minimum</label>
                                <input type="number" id="stok_minimum" name="stok_minimum" list="saran_stok_minimum" required min="0" value="0"><datalist id="saran_stok_minimum"><?php foreach ($daftar_saran['stok_minimum'] as $saran): ?><option value="<?php echo htmlspecialchars($saran, ENT_QUOTES, 'UTF-8'); ?>"></option><?php endforeach; ?></datalist>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_expired">Tanggal Expired</label>
                                <input type="date" id="tanggal_expired" name="tanggal_expired">
                                <small class="form-help">Pilih tanggal sesuai kemasan. Kosongkan jika barang tidak memiliki tanggal kedaluwarsa.</small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="deskripsi">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Tulis keterangan barang jika diperlukan"></textarea>
                            <small class="form-help">Deskripsi tetap diisi sesuai kondisi barang agar informasinya tidak keliru.</small>
                        </div>

                        <button type="submit" class="btn btn-primary">Tambah barang</button>
                    </form>
                </div>

                <!-- Data barang Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Daftar barang</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama barang</th>
                                <th>Kategori</th>
                                <th>Satuan</th>
                                <th>Harga Beli</th>
                                <th>Harga Jual</th>
                                <th>Diskon</th>
                                <th>Stok</th>
                                <th>Stok Min</th>
                                <th>Expired</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($barang_rows as $row): ?>
                            <tr>
                                <td><?php echo $row['kode_barang']; ?></td>
                                <td><?php echo $row['nama_barang']; ?></td>
                                <td><?php echo $row['nama_kategori']; ?></td>
                                <td><?php echo $row['satuan']; ?></td>
                                <td><?php echo formatCurrency($row['harga_beli']); ?></td>
                                <td><?php echo formatCurrency($row['harga_jual']); ?></td>
                                <td><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['stok'] <= $row['stok_minimum'] ? 'badge-danger' : 'badge-success'; ?>">
                                        <?php echo $row['stok']; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['stok_minimum']; ?></td>
                                <td>
                                    <?php 
                                    if ($row['tanggal_expired']) {
                                        $expired = strtotime($row['tanggal_expired']);
                                        $now = time();
                                        $days_left = ($expired - $now) / (60 * 60 * 24);
                                        
                                        if ($days_left < 0) {
                                            echo '<span class="badge badge-danger">Expired</span>';
                                        } elseif ($days_left <= 30) {
                                            echo '<span class="badge badge-warning">' . date('d/m/Y', $expired) . '</span>';
                                        } else {
                                            echo date('d/m/Y', $expired);
                                        }
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <button onclick="editbarang(<?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                            class="btn btn-warning btn-sm">Edit</button>
                                    <button onclick="deletebarang(<?php echo $row['id']; ?>)" 
                                            class="btn btn-danger btn-sm">Hapus</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; max-height: 90%; overflow-y: auto;">
            <h2>Edit barang</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kode_barang">Kode barang</label>
                        <input type="text" id="edit_kode_barang" name="kode_barang" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_nama_barang">Nama barang</label>
                        <input type="text" id="edit_nama_barang" name="nama_barang" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kategori_id">Kategori</label>
                        <select id="edit_kategori_id" name="kategori_id" required>
                            <?php 
                            $kategori_stmt = $kategori->readAll();
                            while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): 
                            ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo $row['nama_kategori']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_satuan">Satuan</label>
                        <input type="text" id="edit_satuan" name="satuan" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_harga_beli">Harga Beli</label>
                        <input type="number" id="edit_harga_beli" name="harga_beli" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="edit_harga_jual">Harga Jual</label>
                        <input type="number" id="edit_harga_jual" name="harga_jual" required min="0" step="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_diskon">Diskon Default (Rp)</label>
                        <input type="number" id="edit_diskon" name="diskon" min="0" step="100" value="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_stok">Stok</label>
                        <input type="number" id="edit_stok" name="stok" required min="0">
                    </div>
                    <div class="form-group">
                        <label for="edit_stok_minimum">Stok Minimum</label>
                        <input type="number" id="edit_stok_minimum" name="stok_minimum" required min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_tanggal_expired">Tanggal Expired</label>
                        <input type="date" id="edit_tanggal_expired" name="tanggal_expired">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editbarang(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_kode_barang').value = data.kode_barang;
            document.getElementById('edit_nama_barang').value = data.nama_barang;
            document.getElementById('edit_kategori_id').value = data.kategori_id;
            document.getElementById('edit_satuan').value = data.satuan;
            document.getElementById('edit_harga_beli').value = data.harga_beli;
            document.getElementById('edit_harga_jual').value = data.harga_jual;
            document.getElementById('edit_diskon').value = data.diskon || 0;
            document.getElementById('edit_stok').value = data.stok;
            document.getElementById('edit_stok_minimum').value = data.stok_minimum;
            document.getElementById('edit_tanggal_expired').value = data.tanggal_expired;
            document.getElementById('edit_deskripsi').value = data.deskripsi;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deletebarang(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data barang ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal when clicking outside
        document.getElementById('editModal').onclick = function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
