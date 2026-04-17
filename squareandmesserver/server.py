"""
一个服务器 用于代理广场文章和用户通知列表
支持功能接口：
获取广场文章列表（需要支持筛选器） GET /articles
获取文章详情、评论、点赞 GET /articles/<article_id>
发布、编辑、删除文章 POST /newartivcle , POST /articles/<article_id>/update,GET /articles/<article_id>/delete
发送、编辑、删除评论 POST /articles/<article_id>/comment, POST /articles/<article_id>/comment/<comment_id>/update, GET /articles/<article_id>/comment/<comment_id>/delete

获取用户通知列表 GET /notifications/<user_id>
获取通知详情    GET /notifications/<user_id>/<notification_id>
标记状态（已读、未读..）    GET /notifications/<user_id>/<notification_id>/(readed/unreaded)
添加消息    POST /notifications/<user_id>/add
删除消息    GET /notifications/<user_id>/<notification_id>/delete

目录结构：
- server.py  # 服务器主程序
- activers.py  # 活动相关的功能模块
- base/ # 数据存储目录
    - articles/  # 文章数据，包含文章的点赞和评论
        - <article_id>.json
    - notes/  # 用户通知数据
        - <user_id>.json
"""
"""
高性能服务器实现（内存缓存优化版）
- 所有数据操作优先走内存缓存
- 硬盘仅用于持久化存储
- 模块化设计：cache.py + service.py
"""

from flask import Flask, jsonify, request
import os
import threading
from pathlib import Path
from cache import MemoryCache
from service import ArticleService, NotificationService

app = Flask(__name__)

# 确保数据目录存在
def init_data_dirs():
    base_dir = (Path(".") / "base").resolve()
    (base_dir / "articles").mkdir(parents=True, exist_ok=True)
    (base_dir / "notes").mkdir(parents=True, exist_ok=True)

# 在应用启动时初始化
init_data_dirs()

# 错误响应辅助函数
def error_response(message, status_code=400):
    return jsonify({"error": message}), status_code

# ======================
# 文章相关API
# ======================
# ... 之前的代码保持不变 ...

@app.route('/articles', methods=['GET'])
def get_articles():
    """获取广场文章列表（支持分类、clubid、acid筛选）"""
    try:
        limit = request.args.get('limit', default=10, type=int)
        offset = request.args.get('offset', default=0, type=int)
        sort = request.args.get('sort', default='newest')
        category = request.args.get('category', default=None)
        clubid = request.args.get('clubid', default=None)
        acid = request.args.get('acid', default=None)
        
        result = ArticleService.get_articles(limit, offset, sort, category, clubid, acid)
        return jsonify(result)
    except Exception as e:
        return error_response(str(e), 500)
    
@app.route('/articles/<article_id>', methods=['GET'])
def get_article_detail(article_id):
    """获取文章详情"""
    try:
        article = ArticleService.get_article(article_id)
        if not article:
            return error_response("文章不存在", 404)
        return jsonify(article)
    except Exception as e:
        return error_response(str(e), 500)
@app.route('/newarticle', methods=['POST'])
def create_article():
    """发布新文章（支持分类、clubid、acid）"""
    try:
        data = request.json
        article_id = ArticleService.create_article(
            title=data['title'],
            content=data['content'],
            author_id=data.get('author_id', 'anonymous'),
            category=data.get('category', 'general'),  # 默认分类
            clubid=data.get('clubid'),
            acid=data.get('acid')
        )
        return jsonify({"id": article_id, "message": "文章创建成功"}), 201
    except KeyError as e:
        return error_response(f"缺少必要字段: {str(e)}", 400)
    except ValueError as e:
        return error_response(str(e), 400)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/articles/<article_id>/update', methods=['POST'])
def update_article(article_id):
    """编辑文章（支持更新分类、clubid、acid）"""
    try:
        data = request.json
        ArticleService.update_article(
            article_id,
            title=data.get('title'),
            content=data.get('content'),
            category=data.get('category'),
            clubid=data.get('clubid'),
            acid=data.get('acid')
        )
        return jsonify({"message": "文章更新成功"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/articles/<article_id>/delete', methods=['GET', 'DELETE'])
def delete_article(article_id):
    """删除文章（支持GET和DELETE方法）"""
    try:
        ArticleService.delete_article(article_id)
        return jsonify({"message": "文章已删除并备份"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)
    
@app.route('/articles/<article_id>/comment', methods=['POST'])
def add_comment(article_id):
    """发送评论（支持回复ID）"""
    try:
        data = request.json
        comment_id = ArticleService.add_comment(
            article_id,
            content=data['content'],
            user_id=data.get('user_id', 'anonymous'),
            reply_to=data.get('reply_to')  # 支持回复ID
        )
        return jsonify({"id": comment_id, "message": "评论已添加"}), 201
    except KeyError:
        return error_response("缺少必要字段: content", 400)
    except ValueError as e:
        return error_response(str(e), 400)
    except Exception as e:
        return error_response(str(e), 500)

# ... 其余代码保持不变 ...
@app.route('/articles/<article_id>/comment/<comment_id>/update', methods=['POST'])
def update_comment(article_id, comment_id):
    """编辑评论"""
    try:
        data = request.json
        ArticleService.update_comment(
            article_id,
            comment_id,
            content=data['content']
        )
        return jsonify({"message": "评论已更新"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/articles/<article_id>/comment/<comment_id>/delete', methods=['GET'])
def delete_comment(article_id, comment_id):
    """删除评论"""
    try:
        ArticleService.delete_comment(article_id, comment_id)
        return jsonify({"message": "评论已删除"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)

# ======================
# 通知相关API
# ======================

@app.route('/notifications/<user_id>', methods=['GET'])
def get_notifications(user_id):
    """获取用户通知列表"""
    try:
        limit = request.args.get('limit', default=20, type=int)
        offset = request.args.get('offset', default=0, type=int)
        notifications = NotificationService.get_notifications(user_id, limit, offset)
        return jsonify(notifications)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/notifications/<user_id>/<notification_id>', methods=['GET'])
def get_notification_detail(user_id, notification_id):
    """获取通知详情"""
    try:
        notification = NotificationService.get_notification(user_id, notification_id)
        if not notification:
            return error_response("通知不存在", 404)
        return jsonify(notification)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/notifications/<user_id>/<notification_id>/<status>', methods=['GET'])
def update_notification_status(user_id, notification_id, status):
    """标记通知状态"""
    try:
        if status not in ['readed', 'unreaded']:
            return error_response("无效的状态值", 400)
        
        NotificationService.update_status(
            user_id, 
            notification_id, 
            is_read=(status == 'readed')
        )
        return jsonify({"message": f"通知状态已更新为 {status}"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/notifications/<user_id>/add', methods=['POST'])
def add_notification(user_id):
    """添加消息"""
    try:
        data = request.json
        notification_id = NotificationService.add_notification(
            user_id,
            message=data['message'],
            ntype=data.get('type', 'info')
        )
        return jsonify({"id": notification_id, "message": "通知已添加"}), 201
    except KeyError:
        return error_response("缺少必要字段: message", 400)
    except ValueError as e:
        return error_response(str(e), 400)
    except Exception as e:
        return error_response(str(e), 500)

@app.route('/notifications/<user_id>/<notification_id>/delete', methods=['GET'])
def delete_notification(user_id, notification_id):
    """删除消息"""
    try:
        NotificationService.delete_notification(user_id, notification_id)
        return jsonify({"message": "通知已删除"})
    except ValueError as e:
        return error_response(str(e), 404)
    except Exception as e:
        return error_response(str(e), 500)

# ======================
# 服务生命周期管理
# ======================

@app.teardown_appcontext
def shutdown_cache(exception=None):
    """应用关闭时清理资源"""
    MemoryCache().shutdown()

if __name__ == '__main__':
    # 在生产环境应使用更安全的设置
    app.run(host='0.0.0.0', port=8117, debug=True)
    