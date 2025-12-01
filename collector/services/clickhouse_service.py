"""
ClickHouse Service for batch inserting logs
"""
import logging
from typing import List, Dict, Any
from clickhouse_driver import Client
from clickhouse_driver.errors import Error as ClickHouseError

from config import Config

logger = logging.getLogger(__name__)


class ClickHouseService:
    """Service for ClickHouse database operations"""
    
    # Column order must match INSERT statement
    COLUMNS = [
        'timestamp', 'log_type', 'subtype', 'device_id', 'device_name',
        'session_id',  # Added for session-based duration tracking
        'src_ip', 'dst_ip', 'src_port', 'dst_port', 'proto', 'service',
        'user', 'user_group', 'hostname', 'category', 'app_name',
        'duration', 'sent_byte', 'rcvd_byte', 'sent_pkt', 'rcvd_pkt',
        # Delta values for accurate time-range calculations (like FortiView)
        'duration_delta', 'sent_delta', 'rcvd_delta',
        'action', 'severity', 'attack_name', 'virus_name', 'url', 'msg',
        'policy_id', 'policy_name', 'src_intf', 'dst_intf',
        # Additional fields
        'src_country', 'dst_country', 'src_name', 'os_name', 'dev_type',
        'log_desc', 'event_type', 'event_subtype', 'profile', 'sni',
        'app_risk', 'app_cat', 'vd', 'level',
        'raw_log'
    ]
    
    def __init__(self):
        """Initialize ClickHouse connection"""
        self.config = Config.get_clickhouse_config()
        self.client = None
        self._connect()
    
    def _connect(self):
        """Establish connection to ClickHouse"""
        try:
            self.client = Client(
                host=self.config['host'],
                port=self.config['port'],
                database=self.config['database'],
                user=self.config['user'],
                password=self.config['password'],
            )
            # Test connection
            self.client.execute('SELECT 1')
            logger.info(f"Connected to ClickHouse at {self.config['host']}:{self.config['port']}")
        except ClickHouseError as e:
            logger.error(f"Failed to connect to ClickHouse: {e}")
            raise
    
    def insert_batch(self, logs: List[Dict[str, Any]]) -> int:
        """
        Insert a batch of logs into ClickHouse.
        
        Args:
            logs: List of parsed log dictionaries
            
        Returns:
            Number of logs inserted
        """
        if not logs:
            return 0
        
        try:
            # Convert dicts to tuples in column order
            rows = []
            for log in logs:
                row = tuple(log.get(col, self._get_default(col)) for col in self.COLUMNS)
                rows.append(row)
            
            # Batch insert
            self.client.execute(
                f"INSERT INTO logs ({', '.join(self.COLUMNS)}) VALUES",
                rows
            )
            
            logger.info(f"Inserted {len(rows)} logs into ClickHouse")
            return len(rows)
            
        except ClickHouseError as e:
            logger.error(f"Failed to insert batch: {e}")
            # Try to reconnect
            self._connect()
            return 0
    
    def _get_default(self, column: str) -> Any:
        """Get default value for a column"""
        defaults = {
            'timestamp': '1970-01-01 00:00:00',
            'log_type': 'traffic',
            'src_ip': '0.0.0.0',
            'dst_ip': '0.0.0.0',
            'src_port': 0,
            'dst_port': 0,
            'proto': 0,
            'session_id': 0,
            'duration': 0,
            'sent_byte': 0,
            'rcvd_byte': 0,
            'sent_pkt': 0,
            'rcvd_pkt': 0,
            'duration_delta': 0,
            'sent_delta': 0,
            'rcvd_delta': 0,
            'severity': 'info',
            'policy_id': 0,
        }
        return defaults.get(column, '')
    
    def ping(self) -> bool:
        """Check if ClickHouse is accessible"""
        try:
            self.client.execute('SELECT 1')
            return True
        except ClickHouseError:
            return False
    
    def close(self):
        """Close ClickHouse connection"""
        if self.client:
            self.client.disconnect()
            logger.info("Disconnected from ClickHouse")
