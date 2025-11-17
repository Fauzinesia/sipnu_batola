<?php
require_once '../../config/koneksi.php';

header('Content-Type: application/json');

if (isset($_GET['id_kecamatan'])) {
    $id_kecamatan = (int)$_GET['id_kecamatan'];
    
    $query = query("SELECT id_desa, nama_desa FROM tb_desa WHERE id_kecamatan = $id_kecamatan ORDER BY nama_desa");
    $desa_list = fetch_all($query);
    
    echo json_encode($desa_list);
} else {
    echo json_encode([]);
}
?>
