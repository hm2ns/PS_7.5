# 专用服务器——代理社团和活动信息，学生综合服务平台专用后端服务
# 全部内存存储，更新时自动转储
"""
社团数据结构（clubs.json）
[{
    "name" => "",
    "description" => "",
    "logo" => "",
    "cover" => "",
    "tags" => [],
    "status" => 0, //0:未入驻 1:入驻 2~4 活动积极 -1:禁止活动 -2 被删除 
    "creator" => "",
    "create_time" => time(),
    "update_time" => time(),
    "members" => [],
    "admins" => [],
    "minister" => [],
    "clubid" => "",
    "points" => 0  // 新增：社团积分
}];
活动数据结构（activities.json）
[{
    "name" => "",
    "description" => "",
    "logo" => "",
    "cover" => "",
    "tags" => [],
    "status" => 0, //0:未发布 1:已发布 -1:禁止活动 -2 被删除 
    "type" => 0, // 0:普通活动 1:官方
    "location" => 0, // 0:校内 1:校外 2:仅线上
    "creator" => "",
    "acttime" => time(),
    "create_time" => time(),
    "endtime" => time(),
    "clubs" => [],
    "members" => [],
    "admins" => [],
    "activityid" => "",
    "comments"=>[]
}];
"""


from flask import Flask, jsonify, request
import indexer
import os
import activers
import threading
import time

app = Flask(__name__)
indexer_lock = threading.Lock()  # 用于索引更新的锁


# ==================== 新增功能 API ====================

@app.route('/club', methods=['POST'])
def api_add_club():
    """添加新社团"""
    data = request.get_json()
    if not data or 'name' not in data:
        return jsonify({"status": "error", "message": "缺少必要参数"}), 400

    # 生成唯一ID
    clubid = activers.generate_id(prefix="club_")

    # 设置默认值
    new_club = {
        "clubid": clubid,
        "name": data['name'],
        "description": data.get('description', ''),
        "logo": data.get('logo', ''),
        "cover": data.get('cover', ''),
        "tags": data.get('tags', []),
        "status": 0,  # 默认非入驻状态
        "creator": data.get('creator', ''),
        "create_time": activers.get_current_timestamp(),
        "update_time": activers.get_current_timestamp(),
        "members": data.get('members', []),
        "admins": data.get('admins', []),
        "minister": data.get('minister', []),
        "points": 0  # 新增：社团积分
    }

    # 保存到数据文件
    with indexer_lock:
        clubs = indexer.get_all_clubs()
        clubs.append(new_club)
        activers.dataWrite("clubs", clubs)

        # 重新初始化索引
        indexer.init()
        # 标记需要更新统计
        indexer.mark_stats_dirty()
        # 标记数据已更改
        indexer.mark_data_changed()

    return jsonify({
        "status": "success",
        "data": new_club
    })


@app.route('/club/<clubid>/update', methods=['POST'])
def api_update_club(clubid):
    """更新社团信息（增量更新缓存）"""
    data = request.get_json()
    if not data:
        return jsonify({"status": "error", "message": "缺少更新数据"}), 400

    with indexer_lock:
        clubs = indexer.get_all_clubs()  # 注意：此函数已注入 views，但我们只取原始数据
        # 实际上，clubs 是 indexer.clubs 的副本，但我们需要直接操作 indexer.clubs

        # 更安全的方式：直接操作 indexer.clubs 字典
        if clubid not in indexer.clubs:
            return jsonify({"status": "not_found", "message": "社团不存在"}), 404

        club = indexer.clubs[clubid]
        # 更新字段（允许更新 points 等）
        for key, value in data.items():
            if key not in ['clubid', 'create_time']:  # 防止修改关键字段
                club[key] = value
        club['update_time'] = activers.get_current_timestamp()

        # 保存到磁盘
        activers.dataWrite("clubs", list(indexer.clubs.values()))

        # 增量更新缓存索引（仅更新该社团）
        indexer.update_club_in_index(clubid)

        # 标记统计和数据变更
        indexer.mark_stats_dirty()
        indexer.mark_data_changed()

        # 返回时注入 views（与 get_club_info 一致）
        result = club.copy()
        result['views'] = indexer.get_club_view_count(clubid)

        return jsonify({
            "status": "success",
            "data": result
        })


@app.route('/activity', methods=['POST'])
def api_add_activity():
    """添加新活动"""
    data = request.get_json()
    if not data or 'name' not in data or not data.get('clubs'):
        return jsonify({"status": "error", "message": "缺少必要参数"}), 400

    # 生成唯一ID
    activityid = activers.generate_id(prefix="act_")

    # 设置默认值
    new_activity = {
        "activityid": activityid,
        "name": data['name'],
        "description": data.get('description', ''),
        "logo": data.get('logo', ''),
        "cover": data.get('cover', ''),
        "tags": data.get('tags', []),
        "status": 0,  # 默认未发布
        "type": data.get('type', 0),
        "location": data.get('location', 0),
        "creator": data.get('creator', ''),
        "acttime": data.get('acttime', ''),
        "create_time": activers.get_current_timestamp(),
        "update_time": activers.get_current_timestamp(),
        "endtime": data.get('endtime', ''),
        "clubs": data['clubs'],
        "members": data.get('members', []),
        "admins": data.get('admins', []),
        "comments": []
    }

    # 保存到数据文件
    with indexer_lock:
        activities = indexer.get_all_activities()
        activities.append(new_activity)
        activers.dataWrite("activities", activities)

        # 重新初始化索引
        indexer.init()
        indexer.mark_stats_dirty()
        indexer.mark_data_changed()

    return jsonify({
        "status": "success",
        "data": new_activity
    })


@app.route('/activity/<activityid>/update', methods=['POST'])
def api_update_activity(activityid):
    """更新活动信息"""
    data = request.get_json()
    if not data:
        return jsonify({"status": "error", "message": "缺少更新数据"}), 400

    with indexer_lock:
        activities = indexer.get_all_activities()
        for i, activity in enumerate(activities):
            if activity['activityid'] == activityid:
                # 更新字段
                for key, value in data.items():
                    if key not in ['activityid', 'create_time']:  # 防止修改关键字段
                        activities[i][key] = value
                activities[i]['update_time'] = activers.get_current_timestamp()

                # 保存并重新索引
                activers.dataWrite("activities", activities)
                indexer.init()
                indexer.mark_stats_dirty()
                indexer.mark_data_changed()

                return jsonify({
                    "status": "success",
                    "data": activities[i]
                })

        return jsonify({"status": "not_found", "message": "活动不存在"}), 404


@app.route('/search', methods=['GET'])
def api_search():
    """全局搜索"""
    query = request.args.get('q', '').lower()
    search_type = request.args.get('type', 'all')  # all, club, activity

    if not query:
        return jsonify({"status": "error", "message": "缺少搜索关键词"}), 400

    results = indexer.search(query, search_type)

    return jsonify({
        "status": "success",
        "data": results
    })


@app.route('/status', methods=['GET'])
def api_status():
    """服务状态检测"""
    return jsonify({
        "status": "success",
        "data": {
            "service": "社团活动服务",
            "version": "1.1.1",  # 版本升级
            "uptime": indexer.get_uptime(),
            "club_count": len(indexer.get_all_clubs()),
            "activity_count": len(indexer.get_all_activities()),
            "index_initialized": indexer.is_initialized(),
            "last_save": indexer.get_last_save_time(),
            "stats_last_update": indexer.get_stats_last_update(),
            "data_changed": indexer.is_data_changed()
        }
    })


@app.route('/stats/clubs', methods=['GET'])
def api_club_stats():
    """获取社团统计信息"""
    force = request.args.get('force', 'false').lower() == 'true'
    stats = indexer.get_club_statistics(force_update=force)
    return jsonify({
        "status": "success",
        "data": stats
    })


@app.route('/stats/activities', methods=['GET'])
def api_activity_stats():
    """获取活动统计信息"""
    force = request.args.get('force', 'false').lower() == 'true'
    stats = indexer.get_activity_statistics(force_update=force)
    return jsonify({
        "status": "success",
        "data": stats
    })


@app.route('/stats', methods=['GET'])
def api_all_stats():
    """获取所有统计信息"""
    force = request.args.get('force', 'false').lower() == 'true'
    club_stats = indexer.get_club_statistics(force_update=force)
    activity_stats = indexer.get_activity_statistics(force_update=force)
    return jsonify({
        "status": "success",
        "data": {
            "clubs": club_stats,
            "activities": activity_stats
        }
    })


@app.route('/save', methods=['GET'])
def api_save():
    """手动触发数据保存"""
    success = indexer.save_to_disk_if_changed(force=True)
    if success:
        return jsonify({
            "status": "success",
            "message": "数据已成功保存到磁盘"
        })
    else:
        return jsonify({
            "status": "success",
            "message": "数据无变更，无需保存"
        })


# ==================== 热度接口 ====================

@app.route('/club/<clubid>/views', methods=['GET'])
def api_get_club_views(clubid):
    """获取社团访问热度"""
    if not indexer.get_club_info(clubid):
        return jsonify({"status": "error", "message": "社团不存在"}), 404
    views = indexer.get_club_view_count(clubid)
    return jsonify({"status": "success", "data": {"clubid": clubid, "views": views}})

# ==================== 新增筛选接口 ====================

@app.route('/clubs/filter', methods=['GET'])
def api_filter_clubs():
    """通过条件筛选社团"""
    name = request.args.get('name', '').lower()
    tags = request.args.get('tags', '')
    status = request.args.get('status', '')
    min_members = request.args.get('min_members', None)
    max_members = request.args.get('max_members', None)
    min_points = request.args.get('min_points', None)  # 新增
    max_points = request.args.get('max_points', None)  # 新增

    tag_list = [t.strip().lower() for t in tags.split(',')] if tags else []

    try:
        min_members = int(min_members) if min_members is not None else None
    except (TypeError, ValueError):
        min_members = None

    try:
        max_members = int(max_members) if max_members is not None else None
    except (TypeError, ValueError):
        max_members = None

    try:
        min_points = int(min_points) if min_points is not None else None  # 新增
    except (TypeError, ValueError):
        min_points = None

    try:
        max_points = int(max_points) if max_points is not None else None  # 新增
    except (TypeError, ValueError):
        max_points = None

    try:
        status = int(status) if status else None
    except (TypeError, ValueError):
        status = None

    filtered_clubs = indexer.filter_clubs(
        name=name,
        tags=tag_list,
        status=status,
        min_members=min_members,
        max_members=max_members,
        min_points=min_points,  # 新增
        max_points=max_points  # 新增
    )

    return jsonify({
        "status": "success",
        "data": filtered_clubs
    })


@app.route('/activities/filter', methods=['GET'])
def api_filter_activities():
    """通过条件筛选活动"""
    name = request.args.get('name', '').lower()
    tags = request.args.get('tags', '')
    status = request.args.get('status', '')
    activity_type = request.args.get('type', '')
    location = request.args.get('location', '')
    start_time = request.args.get('start_time', None)
    end_time = request.args.get('end_time', None)

    tag_list = [t.strip().lower() for t in tags.split(',')] if tags else []

    try:
        status = int(status) if status else None
    except (TypeError, ValueError):
        status = None

    try:
        activity_type = int(activity_type) if activity_type else None
    except (TypeError, ValueError):
        activity_type = None

    try:
        location = int(location) if location else None
    except (TypeError, ValueError):
        location = None

    try:
        start_time = int(start_time) if start_time else None
    except (TypeError, ValueError):
        start_time = None

    try:
        end_time = int(end_time) if end_time else None
    except (TypeError, ValueError):
        end_time = None

    filtered_activities = indexer.filter_activities(
        name=name,
        tags=tag_list,
        status=status,
        activity_type=activity_type,
        location=location,
        start_time=start_time,
        end_time=end_time
    )

    return jsonify({
        "status": "success",
        "data": filtered_activities
    })


# ==================== 原有 API 查询接口 ====================

@app.route('/student/<int:stuid>', methods=['GET'])
def api_student(stuid):
    info = indexer.get_student_info(str(stuid))
    return jsonify({
        "status": "success",
        "data": info
    })


@app.route('/club/<clubid>', methods=['GET'])
def api_club(clubid):
    info = indexer.get_club_info(clubid)
    if not info:
        return jsonify({"status": "not_found", "message": "Club not found"}), 404
    return jsonify({
        "status": "success",
        "data": info
    })


@app.route('/club/<clubid>/adv', methods=['GET'])  # 获取社团详情，并且添加浏览次数
def api_club_adv(clubid):
    info = indexer.get_club_info(clubid, 1)
    if not info:
        return jsonify({"status": "not_found", "message": "Club not found"}), 404
    return jsonify({
        "status": "success",
        "data": info
    })


@app.route('/club/<clubid>/activities', methods=['GET'])
def api_club_activities(clubid):
    activities = indexer.get_club_activities(clubid)
    return jsonify({
        "status": "success",
        "data": activities
    })


@app.route('/activity/<activityid>', methods=['GET'])
def api_activity(activityid):
    info = indexer.get_activity_info(activityid)
    if not info:
        return jsonify({"status": "not_found", "message": "Activity not found"}), 404
    return jsonify({
        "status": "success",
        "data": info
    })


@app.route('/', methods=['GET'])
def home():
    return jsonify({
        "status": "success",
        "message": "社团活动服务 API",
        "version": "1.1.1",
        "endpoints": [
            "/club - POST 添加社团",
            "/club/<clubid>/update - POST 更新社团",
            "/club/<clubid>/views - GET 获取热度",
            "/club/<clubid>/apply - POST 提交申请",
            "/club/<clubid>/applications - GET 获取申请列表",
            "/club/<clubid>/applications/<stuid>/review - POST 审核申请",
            "/activity - POST 添加活动",
            "/activity/<activityid>/update - POST 更新活动",
            "/search?q=keyword&type=all - GET 全局搜索",
            "/status - GET 服务状态",
            "/stats/clubs - GET 社团统计",
            "/stats/activities - GET 活动统计",
            "/stats - GET 全部统计",
            "/save - GET 手动保存数据",
            "/clubs/filter?name=&tags=&status=&min_members=&max_members=&min_points=&max_points= - GET 筛选社团",
            "/activities/filter?name=&tags=&status=&type=&location=&start_time=&end_time= - GET 筛选活动",
            "/student/<stuid> - GET 学生信息",
            "/student/<stuid>/applications - GET 学生申请记录",
            "/club/<clubid> - GET 社团信息",
            "/club/<clubid>/activities - GET 社团活动",
            "/activity/<activityid> - GET 活动信息"
        ]
    })


if __name__ == '__main__':
    if os.name == "nt":
        os.system("cls")
    else:
        os.system("clear")

    # 初始化索引
    indexer.init(max_threads=4)

    # 执行活动归档
    indexer.archive_old_activities()

    # 启动自动保存和统计更新线程
    indexer.start_background_services()

    app.run(host='127.0.0.1', port=8118, debug=True, threaded=True)
