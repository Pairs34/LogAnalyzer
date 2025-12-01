#!/usr/bin/env python3
"""
Forti-Sentinel Log Collector

High-performance UDP Syslog collector for FortiGate logs.
Buffers logs and batch-inserts into ClickHouse for optimal performance.

Usage:
    python main.py

Environment Variables:
    CLICKHOUSE_HOST     - ClickHouse server hostname (default: localhost)
    CLICKHOUSE_PORT     - ClickHouse native port (default: 9000)
    CLICKHOUSE_DATABASE - Database name (default: fortimonitor)
    CLICKHOUSE_USER     - Username (default: default)
    CLICKHOUSE_PASSWORD - Password (default: fortisentinel2024)
    SYSLOG_PORT         - UDP port to listen on (default: 514)
    BUFFER_SIZE         - Max logs before flush (default: 5000)
    FLUSH_INTERVAL      - Max seconds between flushes (default: 5)
"""
import asyncio
import signal
import logging
import sys
from typing import Optional

from config import Config
from parsers import FortiGateParser
from services import ClickHouseService, BufferService

# Configure logging
logging.basicConfig(
    level=getattr(logging, Config.LOG_LEVEL),
    format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
    handlers=[
        logging.StreamHandler(sys.stdout)
    ]
)
logger = logging.getLogger('collector')


class SyslogProtocol(asyncio.DatagramProtocol):
    """UDP protocol handler for syslog messages"""
    
    def __init__(self, collector: 'LogCollector'):
        self.collector = collector
        self.transport = None
    
    def connection_made(self, transport):
        self.transport = transport
        logger.info("UDP server ready to receive logs")
    
    def datagram_received(self, data: bytes, addr: tuple):
        """Handle incoming syslog message"""
        try:
            # Decode message
            raw_log = data.decode('utf-8', errors='ignore').strip()
            
            if not raw_log:
                return
            
            # Parse FortiGate log
            parsed = FortiGateParser.parse(raw_log)
            
            if parsed:
                # Add to buffer (non-blocking)
                asyncio.create_task(self.collector.add_log(parsed))
            
        except Exception as e:
            logger.error(f"Error processing datagram from {addr}: {e}")
    
    def error_received(self, exc):
        logger.error(f"UDP error: {exc}")


class LogCollector:
    """
    Main log collector orchestrator.
    
    Coordinates UDP listening, parsing, buffering, and ClickHouse insertion.
    """
    
    def __init__(self):
        self.clickhouse: Optional[ClickHouseService] = None
        self.buffer: Optional[BufferService] = None
        self.transport = None
        self.protocol = None
        self._running = False
        
        # Statistics
        self.stats = {
            'received': 0,
            'parsed': 0,
            'inserted': 0,
            'errors': 0,
        }
    
    async def start(self):
        """Start the log collector"""
        logger.info("=" * 50)
        logger.info("Forti-Sentinel Log Collector Starting")
        logger.info("=" * 50)
        
        # Initialize ClickHouse connection
        try:
            self.clickhouse = ClickHouseService()
        except Exception as e:
            logger.error(f"Failed to connect to ClickHouse: {e}")
            logger.info("Will retry connection when inserting logs...")
            self.clickhouse = None
        
        # Initialize buffer service
        self.buffer = BufferService(
            flush_callback=self._flush_logs,
            buffer_size=Config.BUFFER_SIZE,
            flush_interval=Config.FLUSH_INTERVAL
        )
        await self.buffer.start()
        
        # Start UDP server
        loop = asyncio.get_running_loop()
        self.transport, self.protocol = await loop.create_datagram_endpoint(
            lambda: SyslogProtocol(self),
            local_addr=(Config.SYSLOG_HOST, Config.SYSLOG_PORT)
        )
        
        self._running = True
        logger.info(f"Listening for syslog on UDP {Config.SYSLOG_HOST}:{Config.SYSLOG_PORT}")
        logger.info(f"Buffer size: {Config.BUFFER_SIZE}, Flush interval: {Config.FLUSH_INTERVAL}s")
        
        # Start stats reporter
        asyncio.create_task(self._report_stats())
    
    async def stop(self):
        """Stop the log collector gracefully"""
        logger.info("Shutting down collector...")
        self._running = False
        
        # Stop buffer (will flush remaining logs)
        if self.buffer:
            await self.buffer.stop()
        
        # Close UDP transport
        if self.transport:
            self.transport.close()
        
        # Close ClickHouse connection
        if self.clickhouse:
            self.clickhouse.close()
        
        logger.info("Collector shutdown complete")
        self._print_final_stats()
    
    async def add_log(self, parsed_log: dict):
        """Add a parsed log to the buffer"""
        self.stats['parsed'] += 1
        await self.buffer.add(parsed_log)
    
    async def _flush_logs(self):
        """Callback for buffer flush - insert logs into ClickHouse"""
        logs = self.buffer.get_pending_logs()
        
        if not logs:
            return
        
        if not self.clickhouse:
            try:
                self.clickhouse = ClickHouseService()
            except Exception as e:
                logger.error(f"Cannot connect to ClickHouse: {e}")
                self.stats['errors'] += len(logs)
                return
        
        try:
            inserted = self.clickhouse.insert_batch(logs)
            self.stats['inserted'] += inserted
        except Exception as e:
            logger.error(f"Failed to insert logs: {e}")
            self.stats['errors'] += len(logs)
            self.clickhouse = None  # Force reconnect
    
    async def _report_stats(self):
        """Periodically report statistics"""
        while self._running:
            await asyncio.sleep(60)  # Report every minute
            logger.info(
                f"Stats - Parsed: {self.stats['parsed']}, "
                f"Inserted: {self.stats['inserted']}, "
                f"Errors: {self.stats['errors']}, "
                f"Buffer: {self.buffer.size if self.buffer else 0}"
            )
    
    def _print_final_stats(self):
        """Print final statistics on shutdown"""
        logger.info("=" * 50)
        logger.info("Final Statistics:")
        logger.info(f"  Total Parsed: {self.stats['parsed']}")
        logger.info(f"  Total Inserted: {self.stats['inserted']}")
        logger.info(f"  Total Errors: {self.stats['errors']}")
        logger.info("=" * 50)


async def main():
    """Main entry point"""
    collector = LogCollector()
    
    # Handle shutdown signals
    loop = asyncio.get_running_loop()
    
    def signal_handler():
        asyncio.create_task(collector.stop())
    
    for sig in (signal.SIGTERM, signal.SIGINT):
        try:
            loop.add_signal_handler(sig, signal_handler)
        except NotImplementedError:
            # Windows doesn't support add_signal_handler
            pass
    
    try:
        await collector.start()
        
        # Keep running until stopped
        while collector._running:
            await asyncio.sleep(1)
            
    except KeyboardInterrupt:
        logger.info("Received keyboard interrupt")
    finally:
        await collector.stop()


if __name__ == '__main__':
    try:
        asyncio.run(main())
    except KeyboardInterrupt:
        pass
