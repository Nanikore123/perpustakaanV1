USE perpustakaanV1;

CREATE TABLE users (
id INT AUTO_INCREMENT PRIMARY KEY,
username VARCHAR(100),
password VARCHAR(255),
role VARCHAR(20)
);

INSERT INTO users (username, password, role)
VALUES
('petugas01', 'petugas123', 'user'),
('admin01', 'admin123', 'admin');

CREATE TABLE buku (
id_buku INT AUTO_INCREMENT PRIMARY KEY,
judul VARCHAR(200),
penulis VARCHAR(100),
penerbit VARCHAR(100),
tahun INT,
stok INT
);

INSERT INTO buku
(judul, penulis, penerbit, tahun, stok)
VALUES
('Basis Data', 'Raghu Ramakrishnan', 'McGraw-Hill', 2003, 5),
('Pemrograman PHP', 'Kevin Tatroe', 'O''Reilly', 2020, 0),
('Algoritma dan Struktur', 'Thomas H. Cormen', 'MIT Press', 2009, 3);

CREATE TABLE anggota (
id_anggota INT AUTO_INCREMENT PRIMARY KEY,
nama VARCHAR(100),
alamat TEXT,
telepon VARCHAR(20),
status VARCHAR(20)
);

INSERT INTO anggota
(nama, alamat, telepon, status)
VALUES
('Budi Santoso', 'Malang', '0811111111', 'aktif'),
('Siti Rahayu', 'Malang', '0822222222', 'aktif'),
('Ahmad Fauzi', 'Malang', '0833333333', 'nonaktif');

CREATE TABLE peminjaman (
id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
id_anggota INT,
id_buku INT,
tanggal_pinjam DATE,
tanggal_kembali DATE,
status VARCHAR(20),
denda INT,
FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota),
FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
);

INSERT INTO peminjaman
(id_anggota, id_buku, tanggal_pinjam, tanggal_kembali, status, denda)
VALUES
(1, 1, '2025-05-01', NULL, 'dipinjam', 0);