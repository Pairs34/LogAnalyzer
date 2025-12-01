"""
Buffer Service for log batching and timed flushing
"""
import asyncio
import time
import logging
from collections import deque
from typing import Optional, Callable, Awaitable

from config import Config

logger = logging.getLogger(__name__)


class BufferService:
    """
    Thread-safe buffer for collecting logs before batch insertion.
    
    Flushes when:
    - Buffer size reaches BUFFER_SIZE (default: 5000)
    - Time since last flush exceeds FLUSH_INTERVAL (default: 5 seconds)
    """
    
    def __init__(
        self,
        flush_callback: Callable[[], Awaitable[None]],
        buffer_size: int = None,
        flush_interval: int = None
    ):
        """
        Initialize buffer service.
        
        Args:
            flush_callback: Async function to call when flushing
            buffer_size: Max logs before forced flush
            flush_interval: Max seconds between flushes
        """
        self.buffer = deque(maxlen=buffer_size or Config.BUFFER_SIZE * 2)  # Extra capacity
        self.flush_callback = flush_callback
        self.buffer_size = buffer_size or Config.BUFFER_SIZE
        self.flush_interval = flush_interval or Config.FLUSH_INTERVAL
        self.last_flush = time.time()
        self._lock = asyncio.Lock()
        self._running = False
        self._flush_task: Optional[asyncio.Task] = None
    
    async def start(self):
        """Start the timer-based flush task"""
        self._running = True
        self._flush_task = asyncio.create_task(self._timer_flush())
        logger.info(
            f"Buffer service started (size={self.buffer_size}, interval={self.flush_interval}s)"
        )
    
    async def stop(self):
        """Stop the buffer service and flush remaining logs"""
        self._running = False
        if self._flush_task:
            self._flush_task.cancel()
            try:
                await self._flush_task
            except asyncio.CancelledError:
                pass
        
        # Final flush
        await self.flush()
        logger.info("Buffer service stopped")
    
    async def add(self, log: dict):
        """
        Add a log to the buffer.
        
        Args:
            log: Parsed log dictionary
        """
        async with self._lock:
            self.buffer.append(log)
            
            # Check if size threshold reached
            if len(self.buffer) >= self.buffer_size:
                await self._do_flush()
    
    async def flush(self) -> int:
        """
        Force flush the buffer.
        
        Returns:
            Number of logs flushed
        """
        async with self._lock:
            return await self._do_flush()
    
    async def _do_flush(self) -> int:
        """Internal flush implementation (must be called with lock held)"""
        if not self.buffer:
            self.last_flush = time.time()
            return 0
        
        # Get all logs from buffer
        logs = list(self.buffer)
        self.buffer.clear()
        self.last_flush = time.time()
        
        count = len(logs)
        logger.debug(f"Flushing {count} logs from buffer")
        
        # Store logs temporarily for callback
        self._pending_logs = logs
        
        try:
            await self.flush_callback()
        except Exception as e:
            logger.error(f"Flush callback error: {e}")
            # Put logs back on failure (up to capacity)
            for log in logs:
                if len(self.buffer) < self.buffer.maxlen:
                    self.buffer.appendleft(log)
        finally:
            self._pending_logs = None
        
        return count
    
    def get_pending_logs(self) -> list:
        """Get logs pending flush (called from flush_callback)"""
        return getattr(self, '_pending_logs', []) or []
    
    async def _timer_flush(self):
        """Background task for time-based flushing"""
        while self._running:
            try:
                await asyncio.sleep(1)  # Check every second
                
                # Check if flush interval exceeded
                if time.time() - self.last_flush >= self.flush_interval:
                    async with self._lock:
                        if self.buffer:  # Only flush if there are logs
                            await self._do_flush()
                            
            except asyncio.CancelledError:
                break
            except Exception as e:
                logger.error(f"Timer flush error: {e}")
    
    @property
    def size(self) -> int:
        """Current buffer size"""
        return len(self.buffer)
    
    @property
    def time_since_flush(self) -> float:
        """Seconds since last flush"""
        return time.time() - self.last_flush
