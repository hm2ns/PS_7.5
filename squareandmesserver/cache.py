"""
内存缓存管理模块（修复版）
- 添加缺失的items()方法
- 仅在数据有更改时才回写到磁盘
- 线程安全设计
- LRU缓存淘汰策略
"""

import threading
import time
import os
import activers
from pathlib import Path
from collections import OrderedDict


class LRUCache:
    def __init__(self, capacity=1000):
        self.cache = OrderedDict()
        self.modified = set()  # 跟踪被修改的项
        self.capacity = capacity
        self.lock = threading.Lock()

    def get(self, key):
        with self.lock:
            if key not in self.cache:
                return None
            self.cache.move_to_end(key)
            return self.cache[key]

    def put(self, key, value):
        with self.lock:
            is_new = key not in self.cache
            if key in self.cache:
                # 检查值是否真正改变
                if self.cache[key] == value:
                    return  # 值未改变，无需标记修改
                self.cache.move_to_end(key)

            self.cache[key] = value
            self.modified.add(key)  # 标记为已修改

            if len(self.cache) > self.capacity:
                removed_key, _ = self.cache.popitem(last=False)
                if removed_key in self.modified:
                    self.modified.remove(removed_key)

    def mark_as_persisted(self, key):
        """标记项已持久化"""
        with self.lock:
            if key in self.modified:
                self.modified.remove(key)

    def get_modified_items(self):
        """获取所有被修改的项"""
        with self.lock:
            return [(key, self.cache[key]) for key in self.modified if key in self.cache]

    def remove(self, key):
        """移除指定键"""
        with self.lock:
            if key in self.cache:
                del self.cache[key]
                if key in self.modified:
                    self.modified.remove(key)

    def items(self):
        """获取所有缓存项 (key, value)"""
        with self.lock:
            return list(self.cache.items())


class MemoryCache:
    _instance = None
    _lock = threading.Lock()

    def __new__(cls):
        with cls._lock:
            if cls._instance is None:
                cls._instance = super(MemoryCache, cls).__new__(cls)
                cls._instance._initialize()
            return cls._instance

    def _initialize(self):
        """初始化缓存系统"""
        # 初始化缓存
        self.articles = LRUCache()
        self.notifications = LRUCache()

        # 从磁盘加载初始数据
        self._load_initial_data()

        # 启动回写线程
        self._shutdown = False
        self._writer_thread = threading.Thread(
            target=self._background_writer, daemon=True)
        self._writer_thread.start()

    def _load_initial_data(self):
        """从磁盘加载初始数据到内存（跳过已备份的文章）"""
        # 加载文章
        articles_dir = Path("base") / "articles"
        backup_articles_dir = Path("backup") / "articles"
        
        if articles_dir.exists():
            for file_path in articles_dir.glob("*.json"):
                article_id = file_path.stem
                
                # 检查是否已备份（表示已删除）
                backup_file = backup_articles_dir / f"{article_id}.json"
                if backup_file.exists():
                    # 如果已备份，跳过加载
                    continue
                
                article = activers.dataRead(f"articles/{article_id}")
                if article:
                    self.articles.put(article_id, article)
                    self.articles.mark_as_persisted(article_id)
        
        # 加载通知
        notes_dir = Path("base") / "notes"
        if notes_dir.exists():
            for file_path in notes_dir.glob("*.json"):
                user_id = file_path.stem
                notifications = activers.dataRead(f"notes/{user_id}")
                if isinstance(notifications, list):
                    self.notifications.put(user_id, notifications)
                    self.notifications.mark_as_persisted(user_id)

    def _background_writer(self):
        """后台回写线程"""
        while not self._shutdown:
            time.sleep(15)  # 15秒检查间隔（比之前更频繁检查，但只写修改数据）
            self._write_modified_to_disk()

    def _write_modified_to_disk(self):
        """只将修改过的数据回写到磁盘"""
        # 回写文章
        modified_articles = self.articles.get_modified_items()
        for article_id, article in modified_articles:
            if activers.dataWrite(f"articles/{article_id}", article):
                self.articles.mark_as_persisted(article_id)  # 成功写入后清除标记

        # 回写通知
        modified_notifications = self.notifications.get_modified_items()
        for user_id, notifications in modified_notifications:
            if activers.dataWrite(f"notes/{user_id}", notifications):
                self.notifications.mark_as_persisted(user_id)  # 成功写入后清除标记

    def shutdown(self):
        """关闭缓存（用于服务停止时）"""
        self._shutdown = True
        # 确保所有修改数据都被写入
        self._write_modified_to_disk()
        # 等待后台线程结束（如果需要）
        if self._writer_thread.is_alive():
            self._writer_thread.join(timeout=2.0)
