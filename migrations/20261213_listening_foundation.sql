-- Explicit opt-in deployment; not run by the application bootstrap.
ALTER TABLE listen_history
    ADD INDEX vb_history_period (user_id, listened_at, id, song_id),
    ADD INDEX vb_history_track (user_id, song_id, listened_at);

CREATE TABLE vb_listening_preferences (
    user_id INT NOT NULL PRIMARY KEY,
    save_history TINYINT NOT NULL DEFAULT 1,
    save_sessions TINYINT NOT NULL DEFAULT 0,
    save_resume TINYINT NOT NULL DEFAULT 0,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    pruned_at INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vb_playback_sessions (
    user_id INT NOT NULL,
    playback_id BINARY(16) NOT NULL,
    song_id INT NOT NULL,
    opened_ms BIGINT UNSIGNED NOT NULL,
    updated_ms BIGINT UNSIGNED NOT NULL,
    sequence_no INT UNSIGNED NOT NULL DEFAULT 0,
    last_end_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
    last_position_ms INT UNSIGNED NULL,
    deck_ms INT UNSIGNED NOT NULL DEFAULT 0,
    content_ms INT UNSIGNED NOT NULL DEFAULT 0,
    source TINYINT UNSIGNED NOT NULL,
    outcome TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, playback_id),
    INDEX vb_session_recent (user_id, updated_ms),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vb_playback_intervals (
    user_id INT NOT NULL,
    playback_id BINARY(16) NOT NULL,
    start_ms BIGINT UNSIGNED NOT NULL,
    end_ms BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, playback_id, start_ms),
    INDEX vb_interval_window (user_id, start_ms, end_ms),
    FOREIGN KEY (user_id, playback_id) REFERENCES vb_playback_sessions(user_id, playback_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vb_resume_positions (
    user_id INT NOT NULL,
    song_id INT NOT NULL,
    position_ms INT UNSIGNED NOT NULL,
    duration_ms INT UNSIGNED NOT NULL,
    updated_ms BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, song_id),
    INDEX vb_resume_recent (user_id, updated_ms),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
