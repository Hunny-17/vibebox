UPDATE songs SET artist='Aurora Ensemble',genre='Jazz',play_count=2,created_at=DATE_SUB(NOW(),INTERVAL 90 DAY) WHERE id=1;
UPDATE songs SET artist='Aurora Ensemble',genre='Jazz',play_count=1,created_at=DATE_SUB(NOW(),INTERVAL 90 DAY) WHERE id=2;
UPDATE songs SET artist='Harbor Quartet',genre='Jazz',play_count=1,created_at=DATE_SUB(NOW(),INTERVAL 60 DAY) WHERE id=3;
UPDATE songs SET artist='Chart Artist',genre='Pop',play_count=999,created_at=DATE_SUB(NOW(),INTERVAL 90 DAY) WHERE id=4;
INSERT INTO songs (title,artist,genre,file_path,created_at,play_count) VALUES
 ('Jazz After Dark','Third Ensemble','Jazz','fixture1.wav',DATE_SUB(NOW(),INTERVAL 4 DAY),0),
 ('Electronic Cut','Fourth Ensemble',NULL,'fixture2.wav',DATE_SUB(NOW(),INTERVAL 8 DAY),3),
 ('Unavailable fixture','Aurora Ensemble','Jazz','nonexistent.wav',DATE_SUB(NOW(),INTERVAL 8 DAY),99),
 ('Jazz Encore','Encore Quartet','Jazz','fixture2.wav',DATE_SUB(NOW(),INTERVAL 11 DAY),0),
 ('Future jazz','Future Ensemble','Jazz','fixture3.wav',DATE_ADD(NOW(),INTERVAL 4 DAY),100);
UPDATE playlist_songs SET added_at=DATE_SUB(NOW(),INTERVAL 1 DAY);
INSERT INTO favorites(user_id,song_id,created_at) VALUES
 (1,1,DATE_SUB(NOW(),INTERVAL 1 DAY)),(2,4,DATE_SUB(NOW(),INTERVAL 1 DAY));
INSERT INTO listen_history(user_id,song_id,listened_at) VALUES
 (1,1,DATE_SUB(NOW(),INTERVAL 1 DAY)),(1,1,DATE_SUB(NOW(),INTERVAL 2 DAY)),
 (1,2,DATE_SUB(NOW(),INTERVAL 20 DAY)),(1,5,DATE_SUB(NOW(),INTERVAL 30 MINUTE)),
 (2,4,DATE_SUB(NOW(),INTERVAL 1 DAY));
