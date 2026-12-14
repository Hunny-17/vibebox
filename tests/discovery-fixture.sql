-- Apply after vibe-fixture.sql in the disposable browser database.
INSERT INTO songs (title,artist,genre,file_path,created_at,play_count) VALUES
 ('Lowercase genre','Case Quartet','jazz','fixture2.wav',DATE_SUB(NOW(),INTERVAL 3 DAY),0),
 ('Fusion catalog','Fusion Quartet','Jazz Fusion','fixture3.wav',DATE_SUB(NOW(),INTERVAL 18 DAY),1),
 ('Unsupported file','Encore Quartet','Jazz','fixture.txt',DATE_SUB(NOW(),INTERVAL 1 DAY),0);
UPDATE songs SET album_id=1 WHERE id=5;
