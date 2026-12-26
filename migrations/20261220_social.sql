CREATE TABLE vb_social_profile (
 uid INT PRIMARY KEY, public TINYINT DEFAULT 0, taste TINYINT DEFAULT 0, activity TINYINT DEFAULT 0,
 compare_ok TINYINT DEFAULT 0, alerts TINYINT DEFAULT 0, bio VARCHAR(240) DEFAULT '', revision INT DEFAULT 0,
 epoch INT NOT NULL DEFAULT 0,
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_edge (
 uid INT, target INT, kind ENUM('follow','block'), PRIMARY KEY(uid,target,kind), INDEX(target,kind),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (target) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_artist (
 uid INT, artist VARCHAR(255) COLLATE utf8mb4_bin, PRIMARY KEY(uid,artist),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_post (
 id INT AUTO_INCREMENT PRIMARY KEY, uid INT NOT NULL, audience ENUM('private','followers','public') NOT NULL,
 caption VARCHAR(500) NOT NULL, nonce CHAR(36) NOT NULL, created DATETIME DEFAULT CURRENT_TIMESTAMP,
 song INT, album INT, playlist INT, original INT, clip INT, offset_ms INT UNSIGNED,
 UNIQUE(uid,nonce), UNIQUE(uid,original), INDEX(uid,id), INDEX(audience,id),
 CHECK ((song IS NOT NULL)+(album IS NOT NULL)+(playlist IS NOT NULL)+(original IS NOT NULL)=1),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (original) REFERENCES vb_social_post(id) ON DELETE CASCADE,
 FOREIGN KEY (song) REFERENCES songs(id) ON DELETE CASCADE,
 FOREIGN KEY (clip) REFERENCES songs(id) ON DELETE CASCADE,
 FOREIGN KEY (album) REFERENCES albums(id) ON DELETE CASCADE,
 FOREIGN KEY (playlist) REFERENCES playlists(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_mark (
 uid INT, post INT, kind ENUM('like','save','hide','report'), epoch INT NOT NULL DEFAULT 0, PRIMARY KEY(uid,post,kind), INDEX(post,kind),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (post) REFERENCES vb_social_post(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_comment (
 id INT AUTO_INCREMENT PRIMARY KEY, uid INT NOT NULL, post INT NOT NULL, body VARCHAR(240) NOT NULL,
 nonce CHAR(36) NOT NULL, song INT, offset_ms INT UNSIGNED, epoch INT NOT NULL DEFAULT 0, UNIQUE(uid,nonce), INDEX(post,id),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (post) REFERENCES vb_social_post(id) ON DELETE CASCADE,
 FOREIGN KEY (song) REFERENCES songs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_pin (
 uid INT, slot TINYINT UNSIGNED, song INT, album INT, playlist INT, PRIMARY KEY(uid,slot),
 CHECK(slot BETWEEN 1 AND 3), CHECK((song IS NOT NULL)+(album IS NOT NULL)+(playlist IS NOT NULL)=1),
 UNIQUE(uid,song), UNIQUE(uid,album), UNIQUE(uid,playlist),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (song) REFERENCES songs(id) ON DELETE CASCADE,
 FOREIGN KEY (album) REFERENCES albums(id) ON DELETE CASCADE,
 FOREIGN KEY (playlist) REFERENCES playlists(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE vb_social_notice (
 id INT AUTO_INCREMENT PRIMARY KEY, uid INT NOT NULL, target INT NOT NULL, post INT, kind ENUM('follow','like','comment','repost'),
 seen TINYINT DEFAULT 0, epoch INT NOT NULL DEFAULT 0, INDEX(uid,id),
 FOREIGN KEY (uid) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (target) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (post) REFERENCES vb_social_post(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
