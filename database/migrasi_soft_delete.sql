-- Migrasi soft delete anggota (jalankan SEKALI pada database yang sudah ada)
-- Lokal (Laragon): database db_kas_bersama.  Hosting: database if0_..._kaskelas.
ALTER TABLE users
  ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1 AFTER role,
  ADD COLUMN dihapus_pada DATETIME NULL AFTER aktif;
