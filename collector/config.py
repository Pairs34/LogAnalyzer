"""
Forti-Sentinel Log Collector Configuration
"""
import os
from dotenv import load_dotenv

load_dotenv()


class Config:
    """Application configuration"""
    
    # ClickHouse settings
    CLICKHOUSE_HOST = os.getenv('CLICKHOUSE_HOST', 'localhost')
    CLICKHOUSE_PORT = int(os.getenv('CLICKHOUSE_PORT', 9000))
    CLICKHOUSE_DATABASE = os.getenv('CLICKHOUSE_DATABASE', 'fortimonitor')
    CLICKHOUSE_USER = os.getenv('CLICKHOUSE_USER', 'default')
    CLICKHOUSE_PASSWORD = os.getenv('CLICKHOUSE_PASSWORD', 'fortisentinel2024')
    
    # UDP Syslog settings
    SYSLOG_HOST = os.getenv('SYSLOG_HOST', '0.0.0.0')
    SYSLOG_PORT = int(os.getenv('SYSLOG_PORT', 514))
    
    # Buffer settings
    BUFFER_SIZE = int(os.getenv('BUFFER_SIZE', 5000))  # Max logs before flush
    FLUSH_INTERVAL = int(os.getenv('FLUSH_INTERVAL', 5))  # Seconds
    
    # Logging
    LOG_LEVEL = os.getenv('LOG_LEVEL', 'INFO')
    
    @classmethod
    def get_clickhouse_config(cls) -> dict:
        """Get ClickHouse connection configuration"""
        return {
            'host': cls.CLICKHOUSE_HOST,
            'port': cls.CLICKHOUSE_PORT,
            'database': cls.CLICKHOUSE_DATABASE,
            'user': cls.CLICKHOUSE_USER,
            'password': cls.CLICKHOUSE_PASSWORD,
        }
