-- Optional; independent of Listening Foundation and Smart Library.
CREATE TABLE vb_recommendation_preferences (
    user_id INT NOT NULL PRIMARY KEY,
    enabled TINYINT NOT NULL DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE vb_recommendation_feedback (
    user_id INT NOT NULL,
    song_id INT NOT NULL,
    preference TINYINT NOT NULL DEFAULT 0,
    hidden TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, song_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB;
