-- Extra rows for the disposable seeded MariaDB browser fixture only.
UPDATE songs SET created_at=DATE_SUB(NOW(),INTERVAL 90 DAY),genre='Pop',play_count=8 WHERE id IN (1,2,3,4);
UPDATE songs SET created_at=NOW(),genre=NULL,play_count=2 WHERE id=3;
UPDATE songs SET artist='Other Artist',genre='Jazz',play_count=1 WHERE id=4;
INSERT INTO favorites(user_id,song_id) VALUES (1,1),(2,4);
INSERT INTO listen_history(user_id,song_id,listened_at) VALUES
 (1,1,DATE_SUB(NOW(),INTERVAL 1 DAY)),(1,1,DATE_SUB(NOW(),INTERVAL 2 DAY)),
 (1,2,DATE_SUB(NOW(),INTERVAL 45 DAY)),(2,4,NOW());
INSERT INTO playlists(user_id,name) VALUES (2,'Other private list');
