-- ============================================
-- Alter tb_anggota untuk menambahkan kolom kontak
-- ============================================

ALTER TABLE `tb_anggota` 
ADD COLUMN `no_hp` varchar(20) DEFAULT NULL AFTER `alamat`,
ADD COLUMN `email` varchar(100) DEFAULT NULL AFTER `no_hp`;

-- Keterangan:
-- no_hp: Nomor HP/WhatsApp anggota
-- email: Email anggota (opsional, bisa diambil dari tb_user jika punya akun)

SELECT 'Kolom no_hp dan email berhasil ditambahkan ke tb_anggota!' as status;
