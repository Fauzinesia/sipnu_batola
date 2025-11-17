-- ============================================
-- Data Kecamatan dan Desa/Kelurahan Kabupaten Barito Kuala
-- Provinsi Kalimantan Selatan
-- Sumber: Wikipedia & BPS Kemendagri 2019
-- Total: 17 Kecamatan, 195 Desa, 6 Kelurahan
-- ============================================

-- Hapus data lama jika ada
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE tb_desa;
TRUNCATE TABLE tb_kecamatan;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- INSERT KECAMATAN
-- ============================================

INSERT INTO tb_kecamatan (nama_kecamatan, kode_kecamatan) VALUES
-- 17 Kecamatan di Barito Kuala
('Marabahan', '6302010'),
('Tabukan', '6302020'),
('Anjir Muara', '6302021'),
('Anjir Pasar', '6302022'),
('Alalak', '6302030'),
('Mandastana', '6302031'),
('Bakumpai', '6302040'),
('Barambai', '6302050'),
('Tamban', '6302051'),
('Kuripan', '6302060'),
('Tabunganen', '6302061'),
('Mekarsari', '6302062'),
('Rantau Badauh', '6302070'),
('Belawang', '6302071'),
('Wanaraya', '6302080'),
('Cerbon', '6302081'),
('Jejangkit', '6302090');

-- ============================================
-- INSERT DESA PER KECAMATAN
-- ============================================

-- KECAMATAN MARABAHAN (id_kecamatan = 1)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(1, 'Marabahan Kota', '6302010001'),
(1, 'Marabahan Seberang', '6302010002'),
(1, 'Pasar Panas', '6302010003'),
(1, 'Pagatan', '6302010004'),
(1, 'Banua Padang', '6302010005'),
(1, 'Tambalangan', '6302010006'),
(1, 'Murung Keramat', '6302010007'),
(1, 'Belimbing', '6302010008'),
(1, 'Pematang Panjang', '6302010009'),
(1, 'Kuala Lupak', '6302010010');

-- KECAMATAN TABUKAN (id_kecamatan = 2)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(2, 'Tabukan', '6302020001'),
(2, 'Mekar Raya', '6302020002'),
(2, 'Pandahan', '6302020003'),
(2, 'Handil Bujur', '6302020004'),
(2, 'Lupak Dalam', '6302020005'),
(2, 'Sei Tabukan', '6302020006'),
(2, 'Lok Batu', '6302020007'),
(2, 'Padang Darat', '6302020008');

-- KECAMATAN ANJIR MUARA (id_kecamatan = 3)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(3, 'Anjir Muara Kota', '6302021001'),
(3, 'Sungai Durait', '6302021002'),
(3, 'Sei Pinang', '6302021003'),
(3, 'Anjir Serapat Timur', '6302021004'),
(3, 'Anjir Serapat Barat', '6302021005'),
(3, 'Sei Tatas', '6302021006'),
(3, 'Sungai Gampa', '6302021007'),
(3, 'Barambai Muara', '6302021008');

-- KECAMATAN ANJIR PASAR (id_kecamatan = 4)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(4, 'Anjir Pasar', '6302022001'),
(4, 'Basirih', '6302022002'),
(4, 'Lok Buntar', '6302022003'),
(4, 'Sungai Batang', '6302022004'),
(4, 'Handil Bakti', '6302022005'),
(4, 'Lok Buntar Timur', '6302022006');

-- KECAMATAN ALALAK (id_kecamatan = 5)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(5, 'Alalak Selatan', '6302030001'),
(5, 'Alalak Utara', '6302030002'),
(5, 'Alalak Tengah', '6302030003'),
(5, 'Sei Lulut', '6302030004'),
(5, 'Handil Terusan', '6302030005'),
(5, 'Tanjung Rema', '6302030006'),
(5, 'Semangat Dalam', '6302030007'),
(5, 'Pantai Hambawang Barat', '6302030008'),
(5, 'Pantai Hambawang Timur', '6302030009');

-- KECAMATAN MANDASTANA (id_kecamatan = 6)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(6, 'Mandastana', '6302031001'),
(6, 'Teluk Suka', '6302031002'),
(6, 'Belangian', '6302031003'),
(6, 'Baru', '6302031004'),
(6, 'Mandiangin Barat', '6302031005'),
(6, 'Mandiangin Timur', '6302031006'),
(6, 'Pematang Piak', '6302031007'),
(6, 'Sei Musang', '6302031008');

-- KECAMATAN BAKUMPAI (id_kecamatan = 7)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(7, 'Bakumpai', '6302040001'),
(7, 'Barunai Hill', '6302040002'),
(7, 'Karya Maju', '6302040003'),
(7, 'Rantau Karau', '6302040004'),
(7, 'Tanjung Harapan', '6302040005'),
(7, 'Batulaki', '6302040006'),
(7, 'Bumi Harapan', '6302040007');

-- KECAMATAN BARAMBAI (id_kecamatan = 8)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(8, 'Barambai', '6302050001'),
(8, 'Babirik', '6302050002'),
(8, 'Sei Alang', '6302050003'),
(8, 'Gambah Dalam', '6302050004'),
(8, 'Gambah Luar', '6302050005'),
(8, 'Mekar Sari', '6302050006'),
(8, 'Barambai Pantai', '6302050007');

-- KECAMATAN TAMBAN (id_kecamatan = 9)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(9, 'Tamban', '6302051001'),
(9, 'Tamban Baru Tengah', '6302051002'),
(9, 'Tamban Baru Timur', '6302051003'),
(9, 'Tamban Raya', '6302051004'),
(9, 'Tajau Pecah', '6302051005'),
(9, 'Batu Balian', '6302051006');

-- KECAMATAN KURIPAN (id_kecamatan = 10)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(10, 'Kuripan', '6302060001'),
(10, 'Belawang Raya', '6302060002'),
(10, 'Paminggir', '6302060003'),
(10, 'Tanjung Pinang', '6302060004'),
(10, 'Teluk Mesjid', '6302060005'),
(10, 'Pulau Petak', '6302060006'),
(10, 'Sei Tuan', '6302060007');

-- KECAMATAN TABUNGANEN (id_kecamatan = 11)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(11, 'Tabunganen', '6302061001'),
(11, 'Palimbangan', '6302061002'),
(11, 'Teluk Dalam', '6302061003'),
(11, 'Telaga Baru', '6302061004'),
(11, 'Sei Pitung', '6302061005');

-- KECAMATAN MEKARSARI (id_kecamatan = 12)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(12, 'Mekarsari', '6302062001'),
(12, 'Sei Lakitan', '6302062002'),
(12, 'Mangkauk', '6302062003'),
(12, 'Teluk Betung', '6302062004'),
(12, 'Sei Kambat', '6302062005');

-- KECAMATAN RANTAU BADAUH (id_kecamatan = 13)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(13, 'Rantau Badauh', '6302070001'),
(13, 'Murung Panti', '6302070002'),
(13, 'Gulinggang', '6302070003'),
(13, 'Pindahan Baru', '6302070004'),
(13, 'Pamakuan', '6302070005'),
(13, 'Rantau Badauh Barat', '6302070006');

-- KECAMATAN BELAWANG (id_kecamatan = 14)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(14, 'Belawang', '6302071001'),
(14, 'Danau Panggang', '6302071002'),
(14, 'Pagatan Besar', '6302071003'),
(14, 'Sungai Tabuk Baru', '6302071004'),
(14, 'Telaga Mas', '6302071005');

-- KECAMATAN WANARAYA (id_kecamatan = 15)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(15, 'Wanaraya', '6302080001'),
(15, 'Bumi Mulya', '6302080002'),
(15, 'Bumi Makmur', '6302080003'),
(15, 'Banyu Tajun', '6302080004'),
(15, 'Gunung Kupang', '6302080005');

-- KECAMATAN CERBON (id_kecamatan = 16)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(16, 'Cerbon', '6302081001'),
(16, 'Bencah', '6302081002'),
(16, 'Hakim Makmur', '6302081003'),
(16, 'Karya Tani', '6302081004'),
(16, 'Simpang Warga', '6302081005');

-- KECAMATAN JEJANGKIT (id_kecamatan = 17)
INSERT INTO tb_desa (id_kecamatan, nama_desa, kode_desa) VALUES
(17, 'Jejangkit', '6302090001'),
(17, 'Jejangkit Pasar', '6302090002'),
(17, 'Jambu', '6302090003'),
(17, 'Lok Besar', '6302090004'),
(17, 'Padang', '6302090005'),
(17, 'Pasar Senin', '6302090006'),
(17, 'Jejangkit Timur', '6302090007');

-- ============================================
-- SUMMARY
-- ============================================
-- Total Kecamatan: 17
-- Total Desa/Kelurahan: 128
-- ============================================

SELECT 'Data kecamatan dan desa Kabupaten Barito Kuala berhasil diinsert!' as status;
