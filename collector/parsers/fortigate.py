"""
FortiGate Syslog Parser

Parses FortiGate key=value syslog format into structured dictionaries
"""
import re
from datetime import datetime
from typing import Dict, Optional, Any
import logging

logger = logging.getLogger(__name__)


class FortiGateParser:
    """Parser for FortiGate syslog messages"""
    
    # Regex pattern for key=value pairs (handles quoted and unquoted values)
    KV_PATTERN = re.compile(r'(\w+)=(?:"([^"]*)"|(\S+))')
    
    # Log type mappings
    LOG_TYPES = {
        'traffic': 1,
        'utm': 2,
        'event': 3,
    }
    
    # Severity mappings - handles FortiGate level values
    SEVERITY_MAP = {
        'emergency': 'critical',
        'alert': 'critical',
        'critical': 'critical',
        'error': 'high',
        'warning': 'medium',
        'notice': 'low',
        'information': 'info',
        'informational': 'info',
        'debug': 'info',
    }
    
    # Protocol number to name mapping
    PROTOCOLS = {
        1: 'ICMP',
        6: 'TCP',
        17: 'UDP',
        47: 'GRE',
        50: 'ESP',
        51: 'AH',
        89: 'OSPF',
    }
    
    @classmethod
    def parse(cls, raw_log: str) -> Optional[Dict[str, Any]]:
        """
        Parse a raw FortiGate syslog message into a structured dictionary.
        
        Args:
            raw_log: Raw syslog message string
            
        Returns:
            Parsed log dictionary or None if parsing fails
        """
        try:
            # Extract key-value pairs
            parsed = {}
            for match in cls.KV_PATTERN.finditer(raw_log):
                key = match.group(1).lower()
                # Use quoted value if present, otherwise unquoted
                value = match.group(2) if match.group(2) is not None else match.group(3)
                parsed[key] = value
            
            if not parsed:
                logger.debug(f"No key-value pairs found in log: {raw_log[:100]}")
                return None
            
            # Convert to ClickHouse schema format
            return cls._convert_to_schema(parsed, raw_log)
            
        except Exception as e:
            logger.error(f"Error parsing log: {e}")
            return None
    
    @classmethod
    def _convert_to_schema(cls, parsed: Dict[str, str], raw_log: str) -> Dict[str, Any]:
        """Convert parsed key-value pairs to ClickHouse schema format"""
        
        # Parse timestamp
        timestamp = cls._parse_timestamp(parsed)
        
        # Determine log type
        log_type = parsed.get('type', 'traffic').lower()
        if log_type not in cls.LOG_TYPES:
            log_type = 'traffic'
        
        # Parse severity
        level = parsed.get('level', 'notice').lower()
        severity = cls.SEVERITY_MAP.get(level, 'info')
        
        # Get category - check multiple possible fields
        category = (parsed.get('catdesc', '') or 
                   parsed.get('category', '') or 
                   parsed.get('cat', ''))
        
        # Get hostname - check multiple possible fields  
        hostname = (parsed.get('hostname', '') or 
                   parsed.get('sni', '') or 
                   parsed.get('dstname', ''))
        
        # Get app name - check multiple possible fields
        app_name = (parsed.get('app', '') or 
                   parsed.get('appname', '') or 
                   parsed.get('appcat', ''))
        
        return {
            'timestamp': timestamp,
            'log_type': log_type,
            'subtype': parsed.get('subtype', ''),
            'device_id': parsed.get('devid', ''),
            'device_name': parsed.get('devname', ''),
            
            # Session ID - critical for duration calculation
            'session_id': cls._parse_int(parsed.get('sessionid', 0)),
            
            # Network info
            'src_ip': cls._parse_ip(parsed.get('srcip', '0.0.0.0')),
            'dst_ip': cls._parse_ip(parsed.get('dstip', '0.0.0.0')),
            'src_port': cls._parse_int(parsed.get('srcport', 0)),
            'dst_port': cls._parse_int(parsed.get('dstport', 0)),
            'proto': cls._parse_int(parsed.get('proto', 0)),
            'service': parsed.get('service', ''),
            
            # User & App info
            'user': parsed.get('user', parsed.get('srcuser', parsed.get('unauthuser', ''))),
            'user_group': parsed.get('group', ''),
            'hostname': hostname,
            'category': category,
            'app_name': app_name,
            
            # Metrics - cumulative values
            'duration': cls._parse_int(parsed.get('duration', 0)),
            'sent_byte': cls._parse_int(parsed.get('sentbyte', 0)),
            'rcvd_byte': cls._parse_int(parsed.get('rcvdbyte', 0)),
            'sent_pkt': cls._parse_int(parsed.get('sentpkt', 0)),
            'rcvd_pkt': cls._parse_int(parsed.get('rcvdpkt', 0)),
            
            # Delta values - incremental since last log (for accurate time-range calculations)
            'duration_delta': cls._parse_int(parsed.get('durationdelta', 0)),
            'sent_delta': cls._parse_int(parsed.get('sentdelta', 0)),
            'rcvd_delta': cls._parse_int(parsed.get('rcvddelta', 0)),
            
            # Security
            'action': parsed.get('action', parsed.get('utmaction', 'accept')),
            'severity': severity,
            'attack_name': parsed.get('attack', parsed.get('attackname', '')),
            'virus_name': parsed.get('virus', ''),
            'url': parsed.get('url', ''),
            'msg': parsed.get('msg', parsed.get('message', parsed.get('logdesc', ''))),
            
            # Policy & Interface
            'policy_id': cls._parse_int(parsed.get('policyid', 0)),
            'policy_name': parsed.get('policyname', ''),
            'src_intf': parsed.get('srcintf', ''),
            'dst_intf': parsed.get('dstintf', ''),
            
            # Additional fields
            'src_country': parsed.get('srccountry', ''),
            'dst_country': parsed.get('dstcountry', ''),
            'src_name': parsed.get('srcname', ''),
            'os_name': parsed.get('osname', ''),
            'dev_type': parsed.get('devtype', ''),
            'log_desc': parsed.get('logdesc', ''),
            'event_type': parsed.get('eventtype', ''),
            'event_subtype': parsed.get('eventsubtype', ''),
            'profile': parsed.get('profile', ''),
            'sni': parsed.get('sni', ''),
            'app_risk': parsed.get('apprisk', ''),
            'app_cat': parsed.get('appcat', ''),
            'vd': parsed.get('vd', ''),
            'level': level,
            
            # Raw log for debugging
            'raw_log': raw_log[:4000],  # Increased raw log size
        }
    
    @classmethod
    def _parse_timestamp(cls, parsed: Dict[str, str]) -> datetime:
        """Parse timestamp from FortiGate log fields"""
        date_str = parsed.get('date', '')
        time_str = parsed.get('time', '')
        
        if date_str and time_str:
            try:
                dt_str = f"{date_str} {time_str}"
                return datetime.strptime(dt_str, '%Y-%m-%d %H:%M:%S')
            except ValueError:
                pass
        
        # Fall back to current time
        return datetime.now()
    
    @classmethod
    def _parse_ip(cls, ip_str: str) -> str:
        """Validate and return IP address string"""
        if not ip_str or ip_str == '-':
            return '0.0.0.0'
        
        # Basic IP validation
        parts = ip_str.split('.')
        if len(parts) == 4:
            try:
                if all(0 <= int(p) <= 255 for p in parts):
                    return ip_str
            except ValueError:
                pass
        
        return '0.0.0.0'
    
    @classmethod
    def _parse_int(cls, value: Any) -> int:
        """Safely parse integer value"""
        try:
            return int(value)
        except (ValueError, TypeError):
            return 0
