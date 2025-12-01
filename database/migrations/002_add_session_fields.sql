-- =============================================
-- Migration 002: Add session tracking and additional fields
-- =============================================

-- Add session_id column for session-based duration calculation
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS session_id UInt64 DEFAULT 0;

-- Add additional useful fields from FortiGate logs
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS src_country String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS dst_country String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS src_name String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS os_name String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS dev_type String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS log_desc String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS event_type String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS event_subtype String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS profile String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS sni String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS app_risk String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS app_cat String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS vd String DEFAULT '';
ALTER TABLE fortimonitor.logs ADD COLUMN IF NOT EXISTS level String DEFAULT '';

-- Create materialized view for session duration calculation
-- This groups logs by session_id to get accurate duration
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.session_duration_mv
ENGINE = AggregatingMergeTree()
PARTITION BY toYYYYMMDD(first_seen)
ORDER BY (session_id, user, app_name)
AS SELECT
    session_id,
    user,
    app_name,
    category,
    hostname,
    src_ip,
    dst_ip,
    min(timestamp) AS first_seen,
    max(timestamp) AS last_seen,
    max(duration) AS reported_duration,
    argMax(sent_byte, timestamp) AS final_sent_byte,
    argMax(rcvd_byte, timestamp) AS final_rcvd_byte,
    count() AS log_count
FROM fortimonitor.logs
WHERE session_id > 0
GROUP BY session_id, user, app_name, category, hostname, src_ip, dst_ip;

-- Update user bandwidth view to use session-based calculation
-- Note: This is a new view, old one still works
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.user_session_stats_mv
ENGINE = SummingMergeTree()
PARTITION BY toYYYYMMDD(day)
ORDER BY (day, user)
AS SELECT
    toDate(timestamp) AS day,
    user,
    uniqExact(session_id) AS unique_sessions,
    count() AS log_count,
    sum(sent_byte) AS total_sent,
    sum(rcvd_byte) AS total_rcvd
FROM fortimonitor.logs
WHERE user != '' AND session_id > 0
GROUP BY day, user;
