-- Load only after the existing isolated integration fixture; never use in a live schema.
SET time_zone = '+00:00';
UPDATE songs SET genre = NULL WHERE id = 4;
INSERT INTO songs (uploaded_by, title, artist, file_path, duration) VALUES
    (2, 'Repeat fixture', 'Audit Artist', 'fixture1.wav', 1),
    (2, 'Deleted fixture track', 'Fixture', 'removed.wav', 1);
INSERT INTO listen_history (user_id, song_id, listened_at) VALUES
    (1, 1, '2024-12-01 17:00:00'), (1, 1, '2024-12-31 17:05:00'),
    (1, 2, '2025-01-01 16:59:00'), (1, 1, '2025-01-31 16:59:00'),
    (1, 1, '2025-01-31 17:01:00'), (1, 4, '2025-12-31 16:59:00'),
    (1, 6, '2025-01-03 12:00:00');
DELETE FROM songs WHERE id = 6;
INSERT INTO listen_history (user_id, song_id, listened_at)
SELECT 4, 1, TIMESTAMPADD(MINUTE, n, '2025-02-01 00:00:00')
FROM (
    SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
    UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14
    UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19
    UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24
) AS minutes;
