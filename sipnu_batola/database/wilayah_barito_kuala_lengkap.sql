-- ============================================
-- Data Kecamatan dan Desa/Kelurahan Kabupaten Barito Kuala
-- Provinsi Kalimantan Selatan
-- Sumber: Wikipedia & Permendagri No. 72 Tahun 2019
-- Total: 17 Kecamatan, 195 Desa, 6 Kelurahan
-- ============================================

-- Hapus data lama jika ada (dengan disable foreign key check)
SET FOREIGN_KEY_CHECKS = 0;

-- Hapus data desa dulu
DELETE FROM tb_desa;
ALTER TABLE tb_desa AUTO_INCREMENT = 1;

-- Hapus data kecamatan
DELETE FROM tb_kecamatan;
ALTER TABLE tb_kecamatan AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- INSERT 17 KECAMATAN
-- ============================================

INSERT INTO tb_kecamatan (nama_kecamatan) VALUES
('Tabunganen'),
('Tamban'),
('Anjir Pasar'),
('Anjir Muara'),
('Alalak'),
('Mandastana'),
('Rantau Badauh'),
('Belawang'),
('Cerbon'),
('Bakumpai'),
('Kuripan'),
('Tabukan'),
('Mekarsari'),
('Barambai'),
('Marabahan'),
('Wanaraya'),
('Jejangkit');

-- ============================================
-- INSERT DESA/KELURAHAN PER KECAMATAN
-- ============================================

-- 1. KECAMATAN TABUNGANEN (14 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(1, 'Beringin Kencana'),
(1, 'Karya Baru'),
(1, 'Kuala Lupak'),
(1, 'Sungai Jingah Besar'),
(1, 'Sungai Telan Besar'),
(1, 'Sungai Telan Kecil'),
(1, 'Sungai Telan Muara'),
(1, 'Sungai Teras Dalam'),
(1, 'Sungai Teras Luar'),
(1, 'Tabunganen Kecil'),
(1, 'Tabunganen Muara'),
(1, 'Tabunganen Pemurus'),
(1, 'Tabunganen Tengah'),
(1, 'Tanggul Rejo');

-- 2. KECAMATAN TAMBAN (16 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(2, 'Damsari'),
(2, 'Jelapat Baru'),
(2, 'Jelapat I'),
(2, 'Koanda'),
(2, 'Purwosari Baru'),
(2, 'Purwosari I'),
(2, 'Purwosari II'),
(2, 'Sekata Baru'),
(2, 'Sidorejo'),
(2, 'Tamban Bangun'),
(2, 'Tamban Bangun Baru'),
(2, 'Tamban Kecil'),
(2, 'Tamban Muara'),
(2, 'Tamban Muara Baru'),
(2, 'Tamban Sari Baru'),
(2, 'Tinggiran II Luar');

-- 3. KECAMATAN ANJIR PASAR (15 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(3, 'Andaman'),
(3, 'Andaman II'),
(3, 'Anjir Pasar Kota'),
(3, 'Anjir Pasar Kota II'),
(3, 'Anjir Pasar Lama'),
(3, 'Anjir Seberang Pasar'),
(3, 'Anjir Seberang Pasar II'),
(3, 'Banyiur'),
(3, 'Barunai Baru'),
(3, 'Danau Karya'),
(3, 'Gandaraya'),
(3, 'Gandaria'),
(3, 'Hilir Mesjid'),
(3, 'Mentaren'),
(3, 'Pandan Sari');

-- 4. KECAMATAN ANJIR MUARA (15 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(4, 'Anjir Muara Kota'),
(4, 'Anjir Muara Kota Tengah'),
(4, 'Anjir Muara Lama'),
(4, 'Anjir Serapat Baru'),
(4, 'Anjir Serapat Baru I'),
(4, 'Anjir Serapat Lama'),
(4, 'Anjir Serapat Muara'),
(4, 'Anjir Serapat Muara I'),
(4, 'Beringin Jaya'),
(4, 'Marabahan Baru'),
(4, 'Patih Muhur'),
(4, 'Patih Muhur Baru'),
(4, 'Sepakat Bersama'),
(4, 'Sungai Punggu'),
(4, 'Sungai Punggu Baru');

-- 5. KECAMATAN ALALAK (15 desa + 3 kelurahan)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(5, 'Berangas Timur'),
(5, 'Beringin'),
(5, 'Pulau Sugara'),
(5, 'Sungai Lumbah'),
(5, 'Tatah Mesjid'),
(5, 'Panca Karya'),
(5, 'Pulau Alalak'),
(5, 'Pulau Sewangi'),
(5, 'Sungai Pitung'),
(5, 'Belandean'),
(5, 'Belandean Muara'),
(5, 'Tanjung Harapan'),
(5, 'Semangat Dalam'),
(5, 'Semangat Bakti'),
(5, 'Semangat Karya'),
(5, 'Berangas'),
(5, 'Berangas Barat'),
(5, 'Handil Bakti');

-- 6. KECAMATAN MANDASTANA (14 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(6, 'Antasan Segara'),
(6, 'Bangkit Baru'),
(6, 'Karang Bunga'),
(6, 'Karang Indah'),
(6, 'Lok Rawa'),
(6, 'Pantai Hambawang'),
(6, 'Puntik Dalam'),
(6, 'Puntik Luar'),
(6, 'Puntik Tengah'),
(6, 'Sungai Ramania'),
(6, 'Tabing Rimbah'),
(6, 'Tanipah'),
(6, 'Tatah Alayung'),
(6, 'Terantang');

-- 7. KECAMATAN RANTAU BADAUH (9 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(7, 'Danda Jaya'),
(7, 'Pindahan Baru'),
(7, 'Simpang Arja'),
(7, 'Sinar Baru'),
(7, 'Sungai Bamban'),
(7, 'Sungai Gampa'),
(7, 'Sungai Gampa Asahi'),
(7, 'Sungai Pantai'),
(7, 'Sungai Sahurai');

-- 8. KECAMATAN BELAWANG (13 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(8, 'Bambangin'),
(8, 'Belawang'),
(8, 'Binaan Baru'),
(8, 'Karang Buah'),
(8, 'Karang Dukuh'),
(8, 'Murung Keramat'),
(8, 'Parimata'),
(8, 'Patih Selera'),
(8, 'Rangga Surya'),
(8, 'Samuda'),
(8, 'Sukaramai'),
(8, 'Sungai Seluang'),
(8, 'Sungai Seluang Pasar');

-- 9. KECAMATAN CERBON (8 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(9, 'Badandan'),
(9, 'Bantuil'),
(9, 'Sawahan'),
(9, 'Simpang Nungki'),
(9, 'Sungai Kambat'),
(9, 'Sungai Rasau'),
(9, 'Sungai Raya'),
(9, 'Sungai Tunjang');

-- 10. KECAMATAN BAKUMPAI (8 desa + 1 kelurahan)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(10, 'Bahalayung'),
(10, 'Balukung'),
(10, 'Banitan'),
(10, 'Batik'),
(10, 'Benua Anyar'),
(10, 'Murung Raya'),
(10, 'Palingkau'),
(10, 'Sungai Lirik'),
(10, 'Lepasan');

-- 11. KECAMATAN KURIPAN (9 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(11, 'Asia Baru'),
(11, 'Batik'),
(11, 'Jambu'),
(11, 'Jambu Baru'),
(11, 'Jarenang'),
(11, 'Kabuau'),
(11, 'Kuripan'),
(11, 'Rimbung Tulang'),
(11, 'Tabatan');

-- 12. KECAMATAN TABUKAN (11 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(12, 'Bandar Karya'),
(12, 'Karya Indah'),
(12, 'Karya Jadi'),
(12, 'Karya Makmur'),
(12, 'Muara Pulau'),
(12, 'Pantang Baru'),
(12, 'Pantang Raya'),
(12, 'Rantau Bamban'),
(12, 'Tabukan Raya'),
(12, 'Tamba Jaya'),
(12, 'Teluk Tamba');

-- 13. KECAMATAN MEKARSARI (9 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(13, 'Indah Sari'),
(13, 'Jelapat II'),
(13, 'Karang Mekar'),
(13, 'Mekarsari'),
(13, 'Tamban Raya'),
(13, 'Tamban Raya Baru'),
(13, 'Tinggiran Baru'),
(13, 'Tinggiran Darat'),
(13, 'Tinggiran Tengah');

-- 14. KECAMATAN BARAMBAI (11 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(14, 'Bagagap'),
(14, 'Barambai'),
(14, 'Handil Barabai'),
(14, 'Karya Baru'),
(14, 'Karya Tani'),
(14, 'Kolam Kanan'),
(14, 'Kolam Kiri'),
(14, 'Kolam Kiri Dalam'),
(14, 'Pendalaman'),
(14, 'Pendalaman Baru'),
(14, 'Sungai Kali');

-- 15. KECAMATAN MARABAHAN (8 desa + 2 kelurahan)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(15, 'Antar Baru'),
(15, 'Antar Jaya'),
(15, 'Antar Raya'),
(15, 'Bagus'),
(15, 'Baliuk'),
(15, 'Karya Maju'),
(15, 'Penghulu'),
(15, 'Sido Makmur'),
(15, 'Marabahan Kota'),
(15, 'Ulu Benteng');

-- 16. KECAMATAN WANARAYA (13 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(16, 'Babat Raya'),
(16, 'Dwipa Sari'),
(16, 'Kolam Kanan'),
(16, 'Kolam Kiri'),
(16, 'Kolam Makmur'),
(16, 'Pinang Habang'),
(16, 'Roham Raya'),
(16, 'Sidomulyo'),
(16, 'Simpang Jaya'),
(16, 'Sumber Rahayu'),
(16, 'Surya Kanta'),
(16, 'Tumih'),
(16, 'Waringin Kencana');

-- 17. KECAMATAN JEJANGKIT (7 desa)
INSERT INTO tb_desa (id_kecamatan, nama_desa) VALUES
(17, 'Bahandang'),
(17, 'Cahaya Baru'),
(17, 'Jejangkit Barat'),
(17, 'Jejangkit Muara'),
(17, 'Jejangkit Pasar'),
(17, 'Jejangkit Timur'),
(17, 'Sampurna');

-- ============================================
-- SUMMARY
-- ============================================
-- Kecamatan: 17
-- Desa: 195
-- Kelurahan: 6
-- Total Desa/Kelurahan: 201
-- Sumber: Wikipedia & Permendagri No. 72 Tahun 2019
-- ============================================

SELECT 'Data kecamatan dan desa/kelurahan Kabupaten Barito Kuala berhasil diinsert!' as status,
       (SELECT COUNT(*) FROM tb_kecamatan) as total_kecamatan,
       (SELECT COUNT(*) FROM tb_desa) as total_desa_kelurahan;
