"""
业务逻辑服务层（更新版）
- 评论支持回复ID和时间记录
- 文章支持分类、clubid、acid筛选
"""

from cache import MemoryCache
import activers


class ArticleService:
    _cache = MemoryCache()

    @classmethod
    def get_articles(cls, limit=10, offset=0, sort="newest", category=None, clubid=None, acid=None):
        """获取分页文章列表（支持分类、clubid、acid筛选）"""
        all_articles = list(cls._cache.articles.items())

        # 筛选处理
        filtered_articles = []
        for _, article in all_articles:
            # 跳过已删除的文章（值为None）
            if article is None:
                continue
            
            # 分类筛选
            if category and article.get("category") != category:
                continue
            # clubid筛选
            if clubid and article.get("clubid") != clubid:
                continue
            # acid筛选
            if acid and article.get("acid") != acid:
                continue
            filtered_articles.append(article)

        # 获取总数
        total_count = len(filtered_articles)

        # 排序处理
        if sort == "newest":
            filtered_articles.sort(key=lambda x: x.get(
                "created_at", 0), reverse=True)
        elif sort == "oldest":
            filtered_articles.sort(key=lambda x: x.get("created_at", 0))

        # 分页
        start = offset
        end = offset + limit
        paginated = filtered_articles[start:end]

        # 返回分页数据和元信息
        return {
            "articles": paginated,
            "pagination": {
                "total_count": total_count,
                "limit": limit,
                "offset": offset,
                "has_more": end < total_count
            },
            "filters": {
                "category": category,
                "clubid": clubid,
                "acid": acid
            }
        }

    @classmethod
    def get_article(cls, article_id):
        """获取单篇文章"""
        return cls._cache.articles.get(article_id)

    @classmethod
    def create_article(cls, title, content, author_id="anonymous", category="general", clubid=None, acid=None):
        """创建新文章（支持分类、clubid、acid）"""
        if not title or not content:
            raise ValueError("标题和内容不能为空")

        article_id = activers.generate_id(prefix="art_")
        article = {
            "id": article_id,
            "title": title,
            "content": content,
            "author_id": author_id,
            "category": category,  # 新增分类字段
            "clubid": clubid,      # 新增clubid字段
            "acid": acid,          # 新增acid字段
            "created_at": activers.get_current_timestamp(),
            "updated_at": activers.get_current_timestamp(),
            "likes": 0,
            "comments": []
        }

        cls._cache.articles.put(article_id, article)
        return article_id

    @classmethod
    def update_article(cls, article_id, title=None, content=None, category=None, clubid=None, acid=None):
        """更新文章（支持更新分类、clubid、acid）"""
        article = cls._cache.articles.get(article_id)
        if not article:
            raise ValueError("文章不存在")
        if title:
            article["title"] = title
        if content:
            article["content"] = content
        if category is not None:
            article["category"] = category
        if clubid is not None:
            article["clubid"] = clubid
        if acid is not None:
            article["acid"] = acid

        article["updated_at"] = activers.get_current_timestamp()

        cls._cache.articles.put(article_id, article)
        return True

    @classmethod
    def add_comment(cls, article_id, content, user_id="anonymous", reply_to=None):
        """添加评论（支持回复ID）"""
        article = cls._cache.articles.get(article_id)
        if not article:
            raise ValueError("文章不存在")

        if not content:
            raise ValueError("评论内容不能为空")

        comment_id = activers.generate_id(prefix="cmt_")
        current_time = activers.get_current_timestamp()
        comment = {
            "id": comment_id,
            "content": content,
            "user_id": user_id,
            "reply_to": reply_to,  # 新增回复ID字段
            "created_at": current_time,
            "updated_at": current_time
        }

        article["comments"].append(comment)
        cls._cache.articles.put(article_id, article)
        return comment_id

    @classmethod
    def update_comment(cls, article_id, comment_id, content):
        """更新评论"""
        article = cls._cache.articles.get(article_id)
        if not article:
            raise ValueError("文章不存在")

        for comment in article["comments"]:
            if comment["id"] == comment_id:
                comment["content"] = content
                comment["updated_at"] = activers.get_current_timestamp()  # 更新编辑时间
                cls._cache.articles.put(article_id, article)
                return True

        raise ValueError("评论不存在")

    @classmethod
    def delete_comment(cls, article_id, comment_id):
        """删除评论"""
        article = cls._cache.articles.get(article_id)
        if not article:
            raise ValueError("文章不存在")

        initial_count = len(article["comments"])
        article["comments"] = [
            c for c in article["comments"] if c["id"] != comment_id]

        if len(article["comments"]) == initial_count:
            raise ValueError("评论不存在")

        cls._cache.articles.put(article_id, article)
        return True

    @classmethod
    def delete_article(cls, article_id):
        """删除文章并备份数据"""
        article = cls._cache.articles.get(article_id)
        if not article:
            raise ValueError("文章不存在")
        
        # 备份数据到backup目录
        backup_success = activers.backup_data(f"articles/{article_id}", article)
        
        if not backup_success:
            raise ValueError("文章备份失败")
        
        # 从磁盘删除原始文件
        delete_success = activers.delete_file(f"articles/{article_id}")
        
        if not delete_success:
            raise ValueError("文章文件删除失败")
        
        # 从内存缓存中移除
        cls._cache.articles.remove(article_id)
        
        return True


class NotificationService:
    _cache = MemoryCache()

    @classmethod
    def get_notifications(cls, user_id, limit=20, offset=0):
        """获取用户通知列表"""
        notifications = cls._cache.notifications.get(user_id) or []
        return notifications[offset:offset+limit]

    @classmethod
    def get_notification(cls, user_id, notification_id):
        """获取单条通知"""
        notifications = cls._cache.notifications.get(user_id) or []
        return next((n for n in notifications if n["id"] == notification_id), None)

    @classmethod
    def add_notification(cls, user_id, message, ntype="info"):
        """添加新通知"""
        if not message:
            raise ValueError("通知内容不能为空")

        notifications = cls._cache.notifications.get(user_id) or []
        notification_id = activers.generate_id(prefix="note_")

        notification = {
            "id": notification_id,
            "message": message,
            "type": ntype,
            "created_at": activers.get_current_timestamp(),
            "read": False
        }

        # 最新通知在前
        notifications.insert(0, notification)
        cls._cache.notifications.put(user_id, notifications)
        return notification_id

    @classmethod
    def update_status(cls, user_id, notification_id, is_read):
        """更新通知状态"""
        notifications = cls._cache.notifications.get(user_id) or []
        for n in notifications:
            if n["id"] == notification_id:
                n["read"] = is_read
                n["read_at"] = activers.get_current_timestamp() if is_read else None
                cls._cache.notifications.put(user_id, notifications)
                return True
        return False

    @classmethod
    def delete_notification(cls, user_id, notification_id):
        """删除通知"""
        notifications = cls._cache.notifications.get(user_id) or []
        initial_count = len(notifications)
        notifications = [
            n for n in notifications if n["id"] != notification_id]

        if len(notifications) == initial_count:
            raise ValueError("通知不存在")

        cls._cache.notifications.put(user_id, notifications)
        return True

