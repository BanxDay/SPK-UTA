<?php
// 1. Koneksi Database
$host = "localhost"; $user = "root"; $pass = ""; $db = "spk_facial_foam";
$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) { die("Koneksi gagal: " . mysqli_connect_error()); }

// --- 2. LOGIKA CRUD KRITERIA (Bobot Total Max 1) ---
$error_kriteria = "";
if (isset($_POST['update_kriteria'])) {
    $id_k = $_POST['id_kriteria'];
    $nama_k = mysqli_real_escape_string($conn, $_POST['nama_kriteria']);
    $tipe_k = $_POST['tipe_kriteria'];
    $bobot_baru = $_POST['bobot_kriteria'] / 100;

    $q_total = mysqli_query($conn, "SELECT SUM(bobot) as total FROM kriteria WHERE id != '$id_k'");
    $row_total = mysqli_fetch_assoc($q_total);
    if (($row_total['total'] + $bobot_baru) > 1.0001) {
        $error_kriteria = "Total bobot tidak boleh lebih dari 100%!";
    } else {
        mysqli_query($conn, "UPDATE kriteria SET nama='$nama_k', tipe='$tipe_k', bobot='$bobot_baru' WHERE id='$id_k'");
        header("Location: index.php"); exit();
    }
}

// --- 3. LOGIKA CRUD ALTERNATIF (Tambah/Edit/Hapus) ---
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM alternatif WHERE id = '$id_hapus'");
    header("Location: index.php"); exit();
}

if (isset($_POST['tambah_produk'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $c1 = $_POST['c1']; $c2 = $_POST['c2']; $c3 = $_POST['c3']; $c4 = $_POST['c4']; $c5 = $_POST['c5'];
    if (!empty($_POST['id_edit'])) {
        $id_edit = $_POST['id_edit'];
        $query = "UPDATE alternatif SET nama_produk='$nama', c1='$c1', c2='$c2', c3='$c3', c4='$c4', c5='$c5' WHERE id='$id_edit'";
    } else {
        $query = "INSERT INTO alternatif (nama_produk, c1, c2, c3, c4, c5) VALUES ('$nama', '$c1', '$c2', '$c3', '$c4', '$c5')";
    }
    mysqli_query($conn, $query);
    header("Location: index.php"); exit();
}

// --- 4. DATA FETCHING ---
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_e = mysqli_real_escape_string($conn, $_GET['edit']);
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM alternatif WHERE id = '$id_e'"));
}
$edit_k = null;
if (isset($_GET['edit_k'])) {
    $id_ek = mysqli_real_escape_string($conn, $_GET['edit_k']);
    $edit_k = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM kriteria WHERE id = '$id_ek'"));
}

$kriteria = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM kriteria"), MYSQLI_ASSOC);
$alternatif = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM alternatif"), MYSQLI_ASSOC);

// --- 5. LOGIKA UTA ---
$hasil_akhir = [];
if (!empty($alternatif)) {
    $min_max = [];
    for ($i = 1; $i <= 5; $i++) {
        $vals = array_column($alternatif, "c$i");
        $min_max["c$i"] = ['min' => (float)min($vals), 'max' => (float)max($vals)];
    }
    foreach ($alternatif as $alt) {
        $total_utility = 0;
        foreach ($kriteria as $idx => $k) {
            $key = "c".($idx+1); $val = (float)$alt[$key];
            $mx = $min_max[$key]['max']; $mn = $min_max[$key]['min'];
            if ($mx == $mn) { $u_i = 1.0; } else {
                $u_i = ($k['tipe'] == 'benefit') ? ($val - $mn)/($mx - $mn) : ($mx - $val)/($mx - $mn);
            }
            $total_utility += ($u_i * $k['bobot']);
        }
        $hasil_akhir[] = ['nama' => $alt['nama_produk'], 'skor_akhir' => round($total_utility, 4)];
    }
    usort($hasil_akhir, function($a, $b) { return $b['skor_akhir'] <=> $a['skor_akhir']; });
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Facial Foam - Metode UTA</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <div class="max-w-6xl mx-auto p-6">
        <header class="mb-8 text-center">
            <h1 class="text-3xl font-bold text-indigo-700 uppercase tracking-tighter">Decision Support System</h1>
            <p class="text-gray-500">Metode UTA (Utility Theory Additive) - Pemilihan Facial Foam Pria</p>
        </header>

        <?php if($error_kriteria): ?>
            <div class="bg-red-500 text-white p-3 rounded-lg mb-4 text-center font-bold"><?= $error_kriteria ?></div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 mb-8 transition-all <?= $edit_data ? 'border-orange-400 ring-1 ring-orange-100' : '' ?>">
            <h2 class="text-lg font-bold mb-4 <?= $edit_data ? 'text-orange-600' : 'text-indigo-600' ?> flex items-center">
                <span class="<?= $edit_data ? 'bg-orange-100' : 'bg-indigo-100' ?> p-2 rounded-lg mr-2">📝</span> 
                <?= $edit_data ? 'Edit Data Alternatif' : 'Input Data Alternatif' ?>
            </h2>
            <form action="" method="POST" class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-7 gap-4">
                <input type="hidden" name="id_edit" value="<?= $edit_data['id'] ?? '' ?>">
                <div class="lg:col-span-1">
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-1">Nama Produk</label>
                    <input type="text" name="nama_produk" value="<?= $edit_data['nama_produk'] ?? '' ?>" required class="w-full border border-gray-200 rounded-lg px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-400 text-sm">
                </div>
                
                <?php 
                $labels = ['Keefektifan (1-5)', 'Efek Samping (1-5)', 'Harga (Nominal)', 'Kemasan (1-5)', 'Ketersediaan (1-5)'];
                for($i=1; $i<=5; $i++): 
                    $val_key = "c".$i;
                ?>
                <div>
                    <label class="block text-[10px] font-black text-gray-400 uppercase mb-1">C<?= $i ?> <span class="text-[8px] italic text-gray-300"><?= $labels[$i-1] ?></span></label>
                    <input type="number" name="c<?= $i ?>" value="<?= $edit_data[$val_key] ?? '' ?>" step="any" required class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-400 outline-none <?= $i==3 ? 'font-bold text-green-600' : '' ?>">
                </div>
                <?php endfor; ?>

                <div class="flex items-end space-x-1">
                    <button type="submit" name="tambah_produk" class="flex-1 <?= $edit_data ? 'bg-orange-500' : 'bg-indigo-600' ?> text-white font-bold py-2 rounded-lg transition shadow-md">
                        <?= $edit_data ? 'Update' : 'Simpan' ?>
                    </button>
                    <?php if($edit_data): ?> <a href="index.php" class="bg-gray-200 p-2 rounded-lg text-xs flex items-center">Batal</a> <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h2 class="text-md font-bold text-gray-700">Kriteria & Bobot</h2>
                    <?php if($edit_k): ?> <a href="index.php" class="text-[10px] text-red-500 font-bold">Batal Edit</a> <?php endif; ?>
                </div>

                <?php if($edit_k): ?>
                <form action="" method="POST" class="mb-4 p-3 bg-gray-50 rounded-lg border">
                    <input type="hidden" name="id_kriteria" value="<?= $edit_k['id'] ?>">
                    <input type="text" name="nama_kriteria" value="<?= $edit_k['nama'] ?>" class="w-full text-xs border p-1 mb-2 rounded">
                    <div class="flex gap-2">
                        <select name="tipe_kriteria" class="text-xs border rounded p-1 flex-1">
                            <option value="benefit" <?= $edit_k['tipe'] == 'benefit' ? 'selected' : '' ?>>Benefit</option>
                            <option value="cost" <?= $edit_k['tipe'] == 'cost' ? 'selected' : '' ?>>Cost</option>
                        </select>
                        <input type="number" name="bobot_kriteria" value="<?= $edit_k['bobot']*100 ?>" class="border rounded p-1 text-xs w-16" min="1" max="100">
                        <button type="submit" name="update_kriteria" class="bg-indigo-600 text-white text-[10px] px-2 rounded font-bold">OK</button>
                    </div>
                </form>
                <?php endif; ?>

                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-left text-gray-400 uppercase">
                            <th class="pb-2">Nama</th>
                            <th class="pb-2 text-right">Bobot</th>
                            <th class="pb-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($kriteria as $k): ?>
                        <tr class="border-b last:border-0 hover:bg-gray-50">
                            <td class="py-2 text-gray-600"><?= $k['nama'] ?> <span class="text-[9px] font-bold text-indigo-400">(<?= strtoupper($k['tipe']) ?>)</span></td>
                            <td class="py-2 text-right font-mono font-bold"><?= $k['bobot'] * 100 ?>%</td>
                            <td class="py-2 text-right"><a href="?edit_k=<?= $k['id'] ?>" class="text-gray-300 hover:text-indigo-600">✎</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 col-span-2 overflow-x-auto">
                <h2 class="text-md font-bold mb-4 text-gray-700 border-b pb-2 text-right uppercase tracking-widest">Dataset Alternatif</h2>
                <table class="w-full text-xs">
                    <thead>
                        <tr class="text-gray-400 uppercase border-b text-center">
                            <th class="pb-2 text-left">Produk</th>
                            <?php for($i=1;$i<=5;$i++) echo "<th class='pb-2'>C$i</th>"; ?>
                            <th class="pb-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($alternatif as $alt): ?>
                        <tr class="border-b last:border-0 hover:bg-gray-50 transition">
                            <td class="py-3 font-semibold text-gray-700 uppercase"><?= $alt['nama_produk'] ?></td>
                            <td class="py-3 text-center"><?= $alt['c1'] ?></td>
                            <td class="py-3 text-center"><?= $alt['c2'] ?></td>
                            <td class="py-3 text-center font-bold text-green-600">Rp<?= number_format($alt['c3'],0,',','.') ?></td>
                            <td class="py-3 text-center"><?= $alt['c4'] ?></td>
                            <td class="py-3 text-center"><?= $alt['c5'] ?></td>
                            <td class="py-3 text-center flex justify-center space-x-2 mt-1">
                                <a href="?edit=<?= $alt['id'] ?>" class="text-indigo-400 hover:text-indigo-600 font-bold">✎</a>
                                <a href="?hapus=<?= $alt['id'] ?>" onclick="return confirm('Hapus data produk ini?')" class="text-red-400 hover:text-red-600 transition">🗑</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white p-8 rounded-2xl shadow-xl border border-indigo-100">
            <h2 class="text-xl font-black mb-6 text-gray-800 flex items-center justify-between">
                <span>🏆 HASIL PERANGKINGAN AKHIR</span>
                <span class="text-xs font-normal text-gray-400 italic">Diurutkan berdasarkan Utilitas Tertinggi</span>
            </h2>
            
            <?php if(empty($hasil_akhir)): ?>
                <div class="text-center py-12"><p class="text-gray-400">Belum ada data alternatif.</p></div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-[10px] text-indigo-400 uppercase tracking-widest border-b-2 border-indigo-50">
                                <th class="p-4 text-left">Ranking</th>
                                <th class="p-4 text-left">Nama Produk</th>
                                <th class="p-4 text-center">Nilai Utilitas $U(g)$</th>
                                <th class="p-4 text-right">Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($hasil_akhir as $idx => $h): ?>
                            <tr class="<?= $idx == 0 ? 'bg-indigo-50/50' : '' ?> border-b hover:bg-gray-50 transition-all">
                                <td class="p-4">
                                    <span class="inline-block w-8 h-8 leading-8 text-center rounded-full <?= $idx == 0 ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-600' ?> font-black text-sm">
                                        <?= $idx + 1 ?>
                                    </span>
                                </td>
                                <td class="p-4 font-bold text-gray-800 uppercase"><?= $h['nama'] ?></td>
                                <td class="p-4 text-center font-mono text-xl font-black text-indigo-700 italic"><?= $h['skor_akhir'] ?></td>
                                <td class="p-4 text-right">
                                    <?php if($idx == 0): ?>
                                        <span class="bg-indigo-600 text-white px-4 py-1.5 rounded-full text-[10px] font-black uppercase shadow-lg shadow-indigo-200">Terpilih</span>
                                    <?php else: ?>
                                        <span class="text-gray-300 font-bold text-[10px] uppercase">Alternatif-<?= $idx+1 ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <footer class="mt-12 text-center text-gray-300 text-[9px] uppercase tracking-[0.3em]">
            Developed with PHP & Tailwind CSS &bull; SPK UTA Method &bull; 2025
        </footer>
    </div>

</body>
</html>