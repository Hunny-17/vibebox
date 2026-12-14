-- Disable ingestion first. Export opt-in data only under approved retention.
DROP TABLE IF EXISTS vb_resume_positions, vb_playback_intervals, vb_playback_sessions, vb_listening_preferences;
-- InnoDB can remove the original automatically created FK index when adding covering indexes.
ALTER TABLE listen_history ADD INDEX vb_history_user_fk_restore (user_id);
ALTER TABLE listen_history DROP INDEX vb_history_period, DROP INDEX vb_history_track;
