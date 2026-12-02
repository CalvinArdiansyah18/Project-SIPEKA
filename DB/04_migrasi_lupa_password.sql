-- =====================================================================
-- SIPEKA - MIGRASI: LUPA PASSWORD (RESET KATA SANDI VIA EMAIL)
-- PostgreSQL 12+
--
-- Gunakan file ini HANYA pada database yang sudah berjalan dan belum
-- memiliki tabel password_reset_tokens. Database baru cukup memakai
-- 01_skema_gabungan.sql (tabel sudah termasuk di sana).
--
-- Aman dijalankan berulang (IF NOT EXISTS).
-- =====================================================================

BEGIN;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id_reset    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_user     INT NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  TIMESTAMPTZ NOT NULL,
    used_at     TIMESTAMPTZ,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT uq_prt_token UNIQUE (token_hash),
    CONSTRAINT fk_prt_user FOREIGN KEY (id_user)
        REFERENCES users (id_user) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_prt_user ON password_reset_tokens (id_user);
CREATE INDEX IF NOT EXISTS idx_prt_expires ON password_reset_tokens (expires_at);

COMMIT;
