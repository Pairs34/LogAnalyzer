<?php

namespace App\Libraries;

use Config\ClickHouse as ClickHouseConfig;
use ClickHouseDB\Client;
use ClickHouseDB\Statement;

/**
 * ClickHouse Client Library
 * 
 * Wrapper class for phpClickHouse client with common query methods
 */
class ClickHouseClient
{
    protected Client $client;
    protected ClickHouseConfig $config;
    protected static ?ClickHouseClient $instance = null;

    /**
     * Constructor - Initialize ClickHouse connection
     */
    public function __construct()
    {
        $this->config = config('ClickHouse');
        
        $this->client = new Client($this->config->getConnectionConfig());
        $this->client->database($this->config->database);
        $this->client->setTimeout($this->config->timeout);
        $this->client->setConnectTimeOut($this->config->connectTimeout);
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): ClickHouseClient
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get the underlying ClickHouse client
     */
    public function getClient(): Client
    {
        return $this->client;
    }

    /**
     * Execute a SELECT query and return results
     */
    public function select(string $sql, array $bindings = []): array
    {
        $statement = $this->client->select($sql, $bindings);
        return $statement->rows();
    }

    /**
     * Execute a query and return Statement object
     */
    public function query(string $sql): Statement
    {
        return $this->client->write($sql);
    }

    /**
     * Insert rows into a table
     */
    public function insert(string $table, array $rows, array $columns = []): Statement
    {
        return $this->client->insert($table, $rows, $columns);
    }

    /**
     * Check database connection
     */
    public function ping(): bool
    {
        return $this->client->ping();
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array
    {
        $sql = "
            SELECT 
                count() as total_logs,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                countIf(log_type = 'utm') as threat_count,
                countIf(action IN ('deny', 'drop', 'block')) as blocked_count,
                uniqExact(src_ip) as unique_sources,
                uniqExact(user) as unique_users
            FROM logs
            WHERE timestamp >= now() - INTERVAL 24 HOUR
        ";
        
        $result = $this->select($sql);
        return $result[0] ?? [];
    }

    /**
     * Get hourly traffic trend for the last 24 hours
     */
    public function getTrafficTrend(int $hours = 24): array
    {
        $sql = "
            SELECT 
                toStartOfHour(timestamp) as hour,
                sum(sent_byte) as sent,
                sum(rcvd_byte) as rcvd,
                count() as log_count
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
            GROUP BY hour
            ORDER BY hour ASC
        ";
        
        return $this->select($sql);
    }

    /**
     * Get top bandwidth users
     */
    public function getTopUsers(int $limit = 10, int $hours = 24): array
    {
        $sql = "
            SELECT 
                user,
                count() as session_count,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bandwidth
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
            GROUP BY user
            ORDER BY total_bandwidth DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get top applications by bandwidth
     */
    public function getTopApplications(int $limit = 10, int $hours = 24): array
    {
        $sql = "
            SELECT 
                app_name,
                count() as session_count,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bandwidth
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND app_name != ''
            GROUP BY app_name
            ORDER BY total_bandwidth DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get recent threats/security events
     */
    public function getRecentThreats(int $limit = 50): array
    {
        $sql = "
            SELECT 
                timestamp,
                log_type,
                subtype,
                src_ip,
                dst_ip,
                action,
                severity,
                attack_name,
                user,
                msg
            FROM logs
            WHERE log_type = 'utm' 
               OR action IN ('deny', 'drop', 'block')
            ORDER BY timestamp DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get threats with pagination and filtering
     */
    public function getThreatsPaginated(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $where = ["(log_type = 'utm' OR action IN ('deny', 'drop', 'block', 'blocked'))"];
        $bindings = [];

        if (!empty($filters['severity'])) {
            $where[] = "severity = {severity:String}";
            $bindings['severity'] = $filters['severity'];
        }

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['src_ip'])) {
            $where[] = "src_ip = toIPv4({src_ip:String})";
            $bindings['src_ip'] = $filters['src_ip'];
        }

        if (!empty($filters['user'])) {
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(attack_name ILIKE {search:String} OR msg ILIKE {search:String} OR hostname ILIKE {search:String})";
            $bindings['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT 
                timestamp,
                log_type,
                subtype,
                src_ip,
                src_port,
                dst_ip,
                dst_port,
                proto,
                service,
                action,
                severity,
                attack_name,
                user,
                msg,
                device_name,
                policy_id,
                raw_log
            FROM logs
            WHERE {$whereClause}
            ORDER BY timestamp DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Get threats count with filtering
     */
    public function getThreatsCount(array $filters = []): int
    {
        $where = ["(log_type = 'utm' OR action IN ('deny', 'drop', 'block', 'blocked'))"];
        $bindings = [];

        if (!empty($filters['severity'])) {
            $where[] = "severity = {severity:String}";
            $bindings['severity'] = $filters['severity'];
        }

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['src_ip'])) {
            $where[] = "src_ip = toIPv4({src_ip:String})";
            $bindings['src_ip'] = $filters['src_ip'];
        }

        if (!empty($filters['user'])) {
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(attack_name ILIKE {search:String} OR msg ILIKE {search:String} OR hostname ILIKE {search:String})";
            $bindings['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT count() as total FROM logs WHERE {$whereClause}";
        $result = $this->select($sql, $bindings);
        
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get blocked logs with pagination and filtering
     */
    public function getBlockedLogsPaginated(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $where = ["action IN ('deny', 'drop', 'block', 'blocked')"];
        $bindings = [];

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['src_ip'])) {
            $where[] = "src_ip = toIPv4({src_ip:String})";
            $bindings['src_ip'] = $filters['src_ip'];
        }

        if (!empty($filters['user'])) {
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['service'])) {
            $where[] = "service ILIKE {service:String}";
            $bindings['service'] = '%' . $filters['service'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(msg ILIKE {search:String} OR hostname ILIKE {search:String} OR app_name ILIKE {search:String})";
            $bindings['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT 
                timestamp,
                src_ip,
                src_port,
                dst_ip,
                dst_port,
                service,
                app_name,
                action,
                user,
                msg,
                hostname,
                category,
                policy_id,
                raw_log
            FROM logs
            WHERE {$whereClause}
            ORDER BY timestamp DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Get blocked logs count with filtering
     */
    public function getBlockedLogsCount(array $filters = []): int
    {
        $where = ["action IN ('deny', 'drop', 'block', 'blocked')"];
        $bindings = [];

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['src_ip'])) {
            $where[] = "src_ip = toIPv4({src_ip:String})";
            $bindings['src_ip'] = $filters['src_ip'];
        }

        if (!empty($filters['user'])) {
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['service'])) {
            $where[] = "service ILIKE {service:String}";
            $bindings['service'] = '%' . $filters['service'] . '%';
        }

        if (!empty($filters['search'])) {
            $where[] = "(msg ILIKE {search:String} OR hostname ILIKE {search:String} OR app_name ILIKE {search:String})";
            $bindings['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT count() as total FROM logs WHERE {$whereClause}";
        $result = $this->select($sql, $bindings);
        
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get user browsing history with all new fields
     */
    public function getUserHistory(string $username, int $limit = 100): array
    {
        $sql = "
            SELECT 
                timestamp,
                session_id,
                hostname,
                sni,
                category,
                app_name,
                service,
                src_ip,
                dst_ip,
                dst_port,
                dst_country,
                sent_byte,
                rcvd_byte,
                duration,
                action,
                subtype,
                os_name,
                dev_type
            FROM logs
            WHERE user = {username:String}
            ORDER BY timestamp DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql, ['username' => $username]);
    }

    /**
     * Get logs with filtering and pagination
     */
    public function getLogs(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $where = ['1 = 1'];
        $bindings = [];

        if (!empty($filters['log_type'])) {
            $where[] = "log_type = {log_type:String}";
            $bindings['log_type'] = $filters['log_type'];
        }

        if (!empty($filters['subtype'])) {
            $where[] = "subtype = {subtype:String}";
            $bindings['subtype'] = $filters['subtype'];
        }

        if (!empty($filters['src_ip'])) {
            // Partial match for IP address (contains)
            $where[] = "toString(src_ip) ILIKE {src_ip:String}";
            $bindings['src_ip'] = '%' . $filters['src_ip'] . '%';
        }

        if (!empty($filters['user'])) {
            // Case-insensitive contains match for username
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['service'])) {
            $where[] = "service ILIKE {service:String}";
            $bindings['service'] = '%' . $filters['service'] . '%';
        }

        if (!empty($filters['start_date'])) {
            $where[] = "timestamp >= toDateTime({start_date:String})";
            $bindings['start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = "timestamp <= toDateTime({end_date:String})";
            $bindings['end_date'] = $filters['end_date'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "
            SELECT *
            FROM logs
            WHERE {$whereClause}
            ORDER BY timestamp DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";

        return $this->select($sql, $bindings);
    }

    /**
     * Get total log count with filters
     */
    public function getLogsCount(array $filters = []): int
    {
        $where = ['1 = 1'];
        $bindings = [];

        if (!empty($filters['log_type'])) {
            $where[] = "log_type = {log_type:String}";
            $bindings['log_type'] = $filters['log_type'];
        }

        if (!empty($filters['subtype'])) {
            $where[] = "subtype = {subtype:String}";
            $bindings['subtype'] = $filters['subtype'];
        }

        if (!empty($filters['src_ip'])) {
            // Partial match for IP address (contains)
            $where[] = "toString(src_ip) ILIKE {src_ip:String}";
            $bindings['src_ip'] = '%' . $filters['src_ip'] . '%';
        }

        if (!empty($filters['user'])) {
            // Case-insensitive contains match for username
            $where[] = "user ILIKE {user:String}";
            $bindings['user'] = '%' . $filters['user'] . '%';
        }

        if (!empty($filters['action'])) {
            $where[] = "action = {action:String}";
            $bindings['action'] = $filters['action'];
        }

        if (!empty($filters['service'])) {
            $where[] = "service ILIKE {service:String}";
            $bindings['service'] = '%' . $filters['service'] . '%';
        }

        if (!empty($filters['start_date'])) {
            $where[] = "timestamp >= toDateTime({start_date:String})";
            $bindings['start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $where[] = "timestamp <= toDateTime({end_date:String})";
            $bindings['end_date'] = $filters['end_date'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT count() as total FROM logs WHERE {$whereClause}";
        $result = $this->select($sql, $bindings);
        
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get user category time statistics
     * Uses session-based duration calculation for accuracy
     */
    public function getUserCategoryStats(string $username, int $hours = 24): array
    {
        $sql = "
            SELECT 
                category,
                count() as visit_count,
                uniqExact(hostname) as site_count,
                sum(max_dur) as total_duration,
                sum(sent) as total_sent,
                sum(rcvd) as total_rcvd
            FROM (
                SELECT 
                    category,
                    session_id,
                    max(duration) as max_dur,
                    argMax(sent_byte, timestamp) as sent,
                    argMax(rcvd_byte, timestamp) as rcvd,
                    any(hostname) as hostname
                FROM logs
                WHERE user = {username:String}
                  AND timestamp >= now() - INTERVAL {$hours} HOUR
                  AND category != ''
                GROUP BY category, session_id
            )
            GROUP BY category
            ORDER BY total_duration DESC
        ";
        
        return $this->select($sql, ['username' => $username]);
    }

    /**
     * Get severity distribution for threats
     */
    public function getSeverityDistribution(int $hours = 24): array
    {
        $sql = "
            SELECT 
                severity,
                count() as count
            FROM logs
            WHERE log_type = 'utm'
              AND timestamp >= now() - INTERVAL {$hours} HOUR
            GROUP BY severity
            ORDER BY severity DESC
        ";

        return $this->select($sql);
    }

    /**
     * Get protocol distribution
     */
    public function getProtocolDistribution(int $hours = 24): array
    {
        $sql = "
            SELECT 
                service,
                count() as count,
                sum(sent_byte + rcvd_byte) as total_bytes
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND service != ''
            GROUP BY service
            ORDER BY count DESC
            LIMIT 10
        ";

        return $this->select($sql);
    }

    /**
     * Full-text search in logs
     */
    public function searchLogs(string $query, int $limit = 100, int $offset = 0): array
    {
        $sql = "
            SELECT *
            FROM logs
            WHERE 
                raw_log ILIKE {query:String}
                OR hostname ILIKE {query:String}
                OR user ILIKE {query:String}
                OR app_name ILIKE {query:String}
                OR category ILIKE {query:String}
                OR msg ILIKE {query:String}
                OR attack_name ILIKE {query:String}
            ORDER BY timestamp DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, ['query' => '%' . $query . '%']);
    }

    /**
     * Count full-text search results
     */
    public function searchLogsCount(string $query): int
    {
        $sql = "
            SELECT count() as total
            FROM logs
            WHERE 
                raw_log ILIKE {query:String}
                OR hostname ILIKE {query:String}
                OR user ILIKE {query:String}
                OR app_name ILIKE {query:String}
                OR category ILIKE {query:String}
                OR msg ILIKE {query:String}
                OR attack_name ILIKE {query:String}
        ";
        
        $result = $this->select($sql, ['query' => '%' . $query . '%']);
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get category statistics with traffic and duration
     */
    public function getCategoryStats(int $hours = 24, int $limit = 50): array
    {
        $sql = "
            SELECT 
                category,
                count() as session_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND category != ''
            GROUP BY category
            ORDER BY total_bytes DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get website/hostname statistics
     */
    public function getWebsiteStats(int $hours = 24, int $limit = 50): array
    {
        $sql = "
            SELECT 
                hostname,
                category,
                count() as visit_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND hostname != ''
            GROUP BY hostname, category
            ORDER BY total_bytes DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get detailed application statistics
     */
    public function getApplicationStats(int $hours = 24, int $limit = 50): array
    {
        $sql = "
            SELECT 
                app_name,
                count() as session_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes,
                avg(duration) as avg_duration
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND app_name != ''
            GROUP BY app_name
            ORDER BY total_bytes DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql);
    }

    /**
     * Get user application stats
     * Uses session-based duration calculation for accuracy
     */
    public function getUserAppStats(string $username, int $hours = 24): array
    {
        $sql = "
            SELECT 
                app_name,
                any(app_cat) as app_cat,
                count() as usage_count,
                sum(max_dur) as total_duration,
                sum(sent) as total_sent,
                sum(rcvd) as total_rcvd
            FROM (
                SELECT 
                    app_name,
                    any(app_cat) as app_cat,
                    session_id,
                    max(duration) as max_dur,
                    argMax(sent_byte, timestamp) as sent,
                    argMax(rcvd_byte, timestamp) as rcvd
                FROM logs
                WHERE user = {username:String}
                  AND timestamp >= now() - INTERVAL {$hours} HOUR
                  AND app_name != ''
                GROUP BY app_name, session_id
            )
            GROUP BY app_name
            ORDER BY total_duration DESC
            LIMIT 20
        ";
        
        return $this->select($sql, ['username' => $username]);
    }

    /**
     * Get user summary stats
     * Uses session-based duration calculation for accuracy
     */
    public function getUserSummary(string $username, int $hours = 24): array
    {
        $sql = "
            SELECT 
                count() as total_logs,
                uniqExact(session_id) as total_sessions,
                uniqExact(hostname) as total_sites,
                uniqExact(category) as total_categories,
                uniqExact(app_name) as total_apps,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                min(timestamp) as first_activity,
                max(timestamp) as last_activity
            FROM logs
            WHERE user = {username:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
        ";
        
        $result = $this->select($sql, ['username' => $username]);
        $summary = $result[0] ?? [];
        
        // Session-based duration calculation
        $durationSql = "
            SELECT sum(max_dur) as total_duration
            FROM (
                SELECT session_id, max(duration) as max_dur
                FROM logs
                WHERE user = {username:String}
                  AND timestamp >= now() - INTERVAL {$hours} HOUR
                GROUP BY session_id
            )
        ";
        $durationResult = $this->select($durationSql, ['username' => $username]);
        $summary['total_duration'] = (int) ($durationResult[0]['total_duration'] ?? 0);
        
        return $summary;
    }

    /**
     * Get user website history with session-based duration
     */
    public function getUserWebsites(string $username, int $hours = 24, int $limit = 50): array
    {
        $sql = "
            SELECT 
                hostname,
                any(category) as category,
                any(dst_country) as country,
                count() as visit_count,
                sum(max_dur) as total_duration,
                sum(sent) as total_sent,
                sum(rcvd) as total_rcvd,
                max(ts) as last_visit
            FROM (
                SELECT 
                    hostname,
                    any(category) as category,
                    any(dst_country) as dst_country,
                    session_id,
                    max(duration) as max_dur,
                    argMax(sent_byte, timestamp) as sent,
                    argMax(rcvd_byte, timestamp) as rcvd,
                    max(timestamp) as ts
                FROM logs
                WHERE user = {username:String}
                  AND timestamp >= now() - INTERVAL {$hours} HOUR
                  AND hostname != ''
                GROUP BY hostname, session_id
            )
            GROUP BY hostname
            ORDER BY total_duration DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql, ['username' => $username]);
    }

    /**
     * Get category detail - websites in category
     */
    public function getCategoryWebsites(string $category, int $hours = 24, int $limit = 50): array
    {
        $sql = "
            SELECT 
                hostname,
                count() as visit_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes
            FROM logs
            WHERE category = {category:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
              AND hostname != ''
            GROUP BY hostname
            ORDER BY total_bytes DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql, ['category' => $category]);
    }

    /**
     * Get category users
     */
    public function getCategoryUsers(string $category, int $hours = 24, int $limit = 30): array
    {
        $sql = "
            SELECT 
                user,
                count() as visit_count,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd
            FROM logs
            WHERE category = {category:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
            GROUP BY user
            ORDER BY total_duration DESC
            LIMIT {$limit}
        ";
        
        return $this->select($sql, ['category' => $category]);
    }

    /**
     * Get application stats with pagination and search
     */
    public function getApplicationStatsPaginated(int $hours = 24, int $limit = 20, int $offset = 0, string $search = ''): array
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND app_name ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT 
                app_name,
                count() as session_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes,
                avg(duration) as avg_duration
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND app_name != ''
              {$searchCondition}
            GROUP BY app_name
            ORDER BY total_bytes DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Count applications with search
     */
    public function getApplicationStatsCount(int $hours = 24, string $search = ''): int
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND app_name ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT count(DISTINCT app_name) as total
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND app_name != ''
              {$searchCondition}
        ";
        
        $result = $this->select($sql, $bindings);
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get users for a specific application
     */
    public function getApplicationUsers(string $appName, int $hours = 24): array
    {
        $sql = "
            SELECT 
                user,
                count() as session_count,
                sum(duration) as total_duration,
                sum(sent_byte + rcvd_byte) as total_bytes
            FROM logs
            WHERE app_name = {appName:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
            GROUP BY user
            ORDER BY total_bytes DESC
            LIMIT 50
        ";
        
        return $this->select($sql, ['appName' => $appName]);
    }

    /**
     * Get category stats with pagination and search
     */
    public function getCategoryStatsPaginated(int $hours = 24, int $limit = 20, int $offset = 0, string $search = ''): array
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND category ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT 
                category,
                count() as session_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND category != ''
              {$searchCondition}
            GROUP BY category
            ORDER BY total_bytes DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Count categories with search
     */
    public function getCategoryStatsCount(int $hours = 24, string $search = ''): int
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND category ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT count(DISTINCT category) as total
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND category != ''
              {$searchCondition}
        ";
        
        $result = $this->select($sql, $bindings);
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get website stats with pagination and search
     */
    public function getWebsiteStatsPaginated(int $hours = 24, int $limit = 20, int $offset = 0, string $search = ''): array
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND (hostname ILIKE {search:String} OR category ILIKE {search:String})";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT 
                hostname,
                category,
                count() as visit_count,
                uniqExact(user) as unique_users,
                sum(duration) as total_duration,
                sum(sent_byte) as total_sent,
                sum(rcvd_byte) as total_rcvd,
                (sum(sent_byte) + sum(rcvd_byte)) as total_bytes
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND hostname != ''
              {$searchCondition}
            GROUP BY hostname, category
            ORDER BY total_bytes DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Count websites with search
     */
    public function getWebsiteStatsCount(int $hours = 24, string $search = ''): int
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND (hostname ILIKE {search:String} OR category ILIKE {search:String})";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT count(DISTINCT hostname) as total
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND hostname != ''
              {$searchCondition}
        ";
        
        $result = $this->select($sql, $bindings);
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Get users for a specific website
     */
    public function getWebsiteUsers(string $hostname, int $hours = 24): array
    {
        $sql = "
            SELECT 
                user,
                count() as visit_count,
                sum(duration) as total_duration,
                sum(sent_byte + rcvd_byte) as total_bytes
            FROM logs
            WHERE hostname = {hostname:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
            GROUP BY user
            ORDER BY total_bytes DESC
            LIMIT 50
        ";
        
        return $this->select($sql, ['hostname' => $hostname]);
    }

    /**
     * Get users for a specific category
     */
    public function getCategoryUsersList(string $category, int $hours = 24): array
    {
        $sql = "
            SELECT 
                user,
                count() as session_count,
                sum(duration) as total_duration,
                sum(sent_byte + rcvd_byte) as total_bytes
            FROM logs
            WHERE category = {category:String}
              AND timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
            GROUP BY user
            ORDER BY total_bytes DESC
            LIMIT 50
        ";
        
        return $this->select($sql, ['category' => $category]);
    }

    /**
     * Get top users with pagination and search
     * Uses delta values for accurate time-range calculations (like FortiView)
     * duration_delta, sent_delta, rcvd_delta are incremental values per log
     */
    public function getTopUsersPaginated(int $hours = 24, int $limit = 20, int $offset = 0, string $search = ''): array
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND user ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        // Use delta values for accurate time-range based calculations
        // This matches how FortiView calculates browsing time
        $sql = "
            SELECT 
                user,
                count(DISTINCT session_id) as session_count,
                sum(sent_delta) as total_sent,
                sum(rcvd_delta) as total_rcvd,
                sum(sent_delta) + sum(rcvd_delta) as total_bandwidth,
                sum(duration_delta) as total_duration,
                uniqExact(category) as unique_categories,
                uniqExact(app_name) as unique_apps
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
              {$searchCondition}
            GROUP BY user
            ORDER BY total_bandwidth DESC
            LIMIT {$limit}
            OFFSET {$offset}
        ";
        
        return $this->select($sql, $bindings);
    }

    /**
     * Count users with search
     */
    public function getTopUsersCount(int $hours = 24, string $search = ''): int
    {
        $searchCondition = '';
        $bindings = [];
        
        if (!empty($search)) {
            $searchCondition = "AND user ILIKE {search:String}";
            $bindings['search'] = '%' . $search . '%';
        }
        
        $sql = "
            SELECT count(DISTINCT user) as total
            FROM logs
            WHERE timestamp >= now() - INTERVAL {$hours} HOUR
              AND user != ''
              {$searchCondition}
        ";
        
        $result = $this->select($sql, $bindings);
        return (int) ($result[0]['total'] ?? 0);
    }
}
