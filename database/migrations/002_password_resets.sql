CREATE TABLE IF NOT EXISTS password_resets (
    user_id              INT PRIMARY KEY,
    token_hash           CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    password_fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    requested_at         DATETIME NOT NULL,
    expires_at           DATETIME NOT NULL,
    INDEX password_reset_token (token_hash),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
