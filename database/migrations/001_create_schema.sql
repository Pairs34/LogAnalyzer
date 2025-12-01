-- =============================================
-- Forti-Sentinel Log Analyzer
-- ClickHouse Database Schema
-- =============================================

-- Create database
CREATE DATABASE IF NOT EXISTS fortimonitor;

-- Create main logs table with MergeTree engine
-- Partitioned by day for optimal disk I/O
CREATE TABLE IF NOT EXISTS fortimonitor.logs
(
    -- Primary timestamp
    timestamp DateTime CODEC(Delta, ZSTD),
    log_id UUID DEFAULT generateUUIDv4(),
    
    -- 1. Metadata
    log_type Enum8('traffic' = 1, 'utm' = 2, 'event' = 3),
    subtype String,
    device_id String,
    device_name String,
    
    -- 2. Network Information
    src_ip IPv4,
    dst_ip IPv4,
    src_port UInt16,
    dst_port UInt16,
    proto UInt8,
    service String,           -- e.g., HTTPS, DNS, SSH
    
    -- 3. User & Application Info
    user String DEFAULT '',
    user_group String DEFAULT '',
    hostname String DEFAULT '', -- FQDN (e.g., google.com)
    category String DEFAULT '', -- e.g., Social Media, Streaming
    app_name String DEFAULT '',
    
    -- 4. Traffic Metrics
    duration UInt32 DEFAULT 0,    -- Duration in seconds
    sent_byte UInt64 DEFAULT 0,
    rcvd_byte UInt64 DEFAULT 0,
    sent_pkt UInt32 DEFAULT 0,
    rcvd_pkt UInt32 DEFAULT 0,
    
    -- 5. Security (UTM) Fields
    action String DEFAULT 'accept',    -- accept, deny, drop, block
    severity Enum8('info'=0, 'low'=1, 'medium'=2, 'high'=3, 'critical'=4) DEFAULT 'info',
    attack_name String DEFAULT '',
    virus_name String DEFAULT '',
    url String DEFAULT '',
    msg String DEFAULT '',
    
    -- 6. Policy & Interface
    policy_id UInt32 DEFAULT 0,
    policy_name String DEFAULT '',
    src_intf String DEFAULT '',
    dst_intf String DEFAULT '',
    
    -- 7. Raw log for debugging
    raw_log String DEFAULT ''
)
ENGINE = MergeTree()
PARTITION BY toYYYYMMDD(timestamp)
ORDER BY (timestamp, log_type, src_ip)
TTL timestamp + INTERVAL 1 YEAR
SETTINGS index_granularity = 8192;

-- Create materialized view for hourly traffic aggregation
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.hourly_traffic_mv
ENGINE = SummingMergeTree()
PARTITION BY toYYYYMM(hour)
ORDER BY (hour, log_type)
AS SELECT
    toStartOfHour(timestamp) AS hour,
    log_type,
    count() AS log_count,
    sum(sent_byte) AS total_sent,
    sum(rcvd_byte) AS total_rcvd,
    uniqExact(src_ip) AS unique_sources,
    uniqExact(dst_ip) AS unique_destinations
FROM fortimonitor.logs
GROUP BY hour, log_type;

-- Create materialized view for user bandwidth tracking
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.user_bandwidth_mv
ENGINE = SummingMergeTree()
PARTITION BY toYYYYMMDD(day)
ORDER BY (day, user)
AS SELECT
    toDate(timestamp) AS day,
    user,
    count() AS session_count,
    sum(sent_byte) AS total_sent,
    sum(rcvd_byte) AS total_rcvd,
    sum(duration) AS total_duration
FROM fortimonitor.logs
WHERE user != ''
GROUP BY day, user;

-- Create materialized view for threat detection
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.threats_mv
ENGINE = MergeTree()
PARTITION BY toYYYYMMDD(timestamp)
ORDER BY (timestamp, severity, src_ip)
AS SELECT
    timestamp,
    log_type,
    subtype,
    src_ip,
    dst_ip,
    action,
    severity,
    attack_name,
    virus_name,
    url,
    msg,
    user,
    device_name
FROM fortimonitor.logs
WHERE log_type = 'utm' OR action IN ('deny', 'drop', 'block');

-- Create materialized view for top applications
CREATE MATERIALIZED VIEW IF NOT EXISTS fortimonitor.app_usage_mv
ENGINE = SummingMergeTree()
PARTITION BY toYYYYMMDD(day)
ORDER BY (day, app_name)
AS SELECT
    toDate(timestamp) AS day,
    app_name,
    count() AS session_count,
    sum(sent_byte) AS total_sent,
    sum(rcvd_byte) AS total_rcvd,
    uniqExact(user) AS unique_users
FROM fortimonitor.logs
WHERE app_name != ''
GROUP BY day, app_name;
