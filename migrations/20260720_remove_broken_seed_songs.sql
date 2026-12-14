START TRANSACTION;

CREATE TEMPORARY TABLE broken_seed_song_ids (
    id INT PRIMARY KEY
) ENGINE=MEMORY;

INSERT INTO broken_seed_song_ids (id)
SELECT id
FROM songs
WHERE title REGEXP '^Song #[0-9]{2}$'
  AND file_path REGEXP '^seed_[0-9]+\\.mp3$';

DELETE ps
FROM playlist_songs ps
JOIN broken_seed_song_ids broken ON broken.id = ps.song_id;

DELETE f
FROM favorites f
JOIN broken_seed_song_ids broken ON broken.id = f.song_id;

DELETE lh
FROM listen_history lh
JOIN broken_seed_song_ids broken ON broken.id = lh.song_id;

DELETE ticket
FROM api_listen_tickets ticket
JOIN broken_seed_song_ids broken ON broken.id = ticket.song_id;

DELETE song
FROM songs song
JOIN broken_seed_song_ids broken ON broken.id = song.id;

DROP TEMPORARY TABLE broken_seed_song_ids;

COMMIT;
