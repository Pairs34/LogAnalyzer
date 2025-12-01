<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * ClickHouse Database Configuration
 * 
 * Configuration settings for ClickHouse OLAP database connection
 */
class ClickHouse extends BaseConfig
{
    /**
     * ClickHouse server host
     */
    public string $host = 'clickhouse';

    /**
     * ClickHouse HTTP port
     */
    public int $port = 8123;

    /**
     * ClickHouse username
     */
    public string $username = 'default';

    /**
     * ClickHouse password
     */
    public string $password = 'fortisentinel2024';

    /**
     * ClickHouse database name
     */
    public string $database = 'fortimonitor';

    /**
     * Use HTTPS connection
     */
    public bool $https = false;

    /**
     * Connection timeout in seconds
     */
    public int $connectTimeout = 5;

    /**
     * Query timeout in seconds
     */
    public int $timeout = 30;

    /**
     * Constructor to load environment variables
     */
    public function __construct()
    {
        parent::__construct();

        // Override with environment variables if available
        $this->host = env('CLICKHOUSE_HOST', $this->host);
        $this->port = (int) env('CLICKHOUSE_PORT', $this->port);
        $this->username = env('CLICKHOUSE_USER', $this->username);
        $this->password = env('CLICKHOUSE_PASSWORD', $this->password);
        $this->database = env('CLICKHOUSE_DATABASE', $this->database);
    }

    /**
     * Get connection config array for phpClickHouse client
     */
    public function getConnectionConfig(): array
    {
        return [
            'host'     => $this->host,
            'port'     => (string) $this->port,
            'username' => $this->username,
            'password' => $this->password,
            'https'    => $this->https,
        ];
    }
}
