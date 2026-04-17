# indexer.py
# 社团与活动索引构建及查询模块（含热度、积分、申请功能）

import os
import threading
import time, activers
from concurrent.futures import ThreadPoolExecutor, as_completed
from typing import Dict, List, Set, Any, Optional, Union


# 角色级别定义
ROLE_LEVELS = {
    "member": 1,
    "club_minister": 3,
    "club_admin": 8,
    "admin": 9
}

# 统计相关配置
CLUB_STATS_UPDATE_INTERVAL = 6 * 3600  # 6小时
ACTIVITY_STATS_UPDATE_INTERVAL = 30 * 60  # 30分钟
AUTO_SAVE_INTERVAL = 300  # 5分钟自动保存

# 归档相关配置
ARCHIVE_OLDER_THAN = 3 * 365 * 24 * 3600  # 3年（秒）

# 全局缓存
due_stu_cache: Dict[str, Dict] = {}
due_clubs_cache: Dict[str, Dict] = {}
clubs: Dict[str, Dict] = {}
activities: Dict[str, Dict] = {}
old_activities: Dict[str, Dict] = {}  # 归档的活动

# 社团访问热度统计
_club_view_counts: Dict[str, int] = {}
_last_view_save_time = 0
VIEW_SAVE_INTERVAL = 300  # 5分钟自动保存热度

# 统计缓存
_club_stats = None
_activity_stats = None
_last_club_stats_update = 0
_last_activity_stats_update = 0
_last_save_time = 0
_stats_dirty = True
_data_changed = False  # 标记数据是否已更改

# 索引初始化状态
_initialized = False
_start_time = time.time()

# 线程锁
cache_lock = threading.Lock()
_progress_lock = threading.Lock()
_completed_tasks = 0
_total_tasks = 0
_save_lock = threading.Lock()
_stats_lock = threading.Lock()
_archive_lock = threading.Lock()
_background_threads_running = False


def _update_progress():
    """更新进度条"""
    global _completed_tasks
    with _progress_lock:
        _completed_tasks += 1
        if _total_tasks > 0:
            percent = (_completed_tasks / _total_tasks) * 100
            bar_len = 20
            filled = int(bar_len * _completed_tasks // _total_tasks)
            bar = '■' * filled + '□' * (bar_len - filled)
            print(f"\r[{bar}] {percent:5.1f}% ", end='', flush=True)
        else:
            print(f"\r任务进度: {_completed_tasks} ", end='', flush=True)


def _ensure_student_cache(stuid: str):
    """确保学生缓存项存在"""
    global due_stu_cache
    if stuid not in due_stu_cache:
        due_stu_cache[stuid] = {
            "basic": {},
            "clubs": {},
            "activities": {},
        }


def addStuCache_Club(stuid: str, clubid: str, data: dict):
    global due_stu_cache
    with cache_lock:
        _ensure_student_cache(stuid)
        due_stu_cache[stuid]['clubs'][clubid] = data
    _update_progress()


def addStuCache_Activities(stuid: str, activityid: str, data: dict):
    global due_stu_cache
    with cache_lock:
        _ensure_student_cache(stuid)
        due_stu_cache[stuid]['activities'][activityid] = data
    _update_progress()


def addClubCache_Activities(clubid: str, acid: str, data: dict):
    global due_clubs_cache
    with cache_lock:
        if clubid not in due_clubs_cache:
            due_clubs_cache[clubid] = {"activities": {}}
        due_clubs_cache[clubid]["activities"][acid] = data
    _update_progress()

def update_club_in_index(clubid: str):
    """
    增量更新单个社团在缓存中的索引（仅更新 due_stu_cache）
    适用于社团成员、管理员等变更后调用
    """
    club = clubs.get(clubid)
    if not club:
        print(f"社团 {clubid} 不存在")
        return

    # 1. 清除该社团在所有学生缓存中的旧记录
    with cache_lock:
        for stuid in list(due_stu_cache.keys()):
            if clubid in due_stu_cache[stuid]['clubs']:
                del due_stu_cache[stuid]['clubs'][clubid]

    # 2. 重新为所有成员建立缓存
    for stuid in club.get('members', []):
        print(f"处理学生 {stuid} 的社团 {clubid} 成员")
        process_club_member(club, stuid)

    # 3. 同时更新该社团关联的活动缓存（可选，若活动依赖社团成员）
    # 此处暂不处理活动，因活动成员通常独立管理
    mark_data_changed()

def process_club_member(club: Dict, stuid: str):
    data = {
        "clubid": club['clubid'],
        "role": "member",
        "level": ROLE_LEVELS["member"],
    }
    if stuid in club.get('admins', []):
        data['role'] = "admin"
        data['level'] = ROLE_LEVELS["admin"]
    elif stuid in club.get('minister', []):
        data['role'] = "minister"
        data['level'] = ROLE_LEVELS["club_minister"]
    addStuCache_Club(stuid, club['clubid'], data)


def process_activity(activity: Dict):
    # 添加社团到活动的关联
    for clubid in activity.get('clubs', []):
        addClubCache_Activities(clubid, activity['activityid'], {
            "activityid": activity['activityid'],
        })

    # 获取活动的所有唯一成员（包括来自社团的成员）
    all_members = set(activity.get('members', []))
    for clubid in activity.get('clubs', []):
        if clubid in clubs:
            all_members.update(clubs[clubid].get('members', []))

    # 处理每个成员
    for stuid in all_members:
        # 初始化为普通成员
        data = {
            "activityid": activity['activityid'],
            "role": "member",
            "level": ROLE_LEVELS["member"],
        }

        # 检查是否是活动管理员
        if stuid in activity.get('admins', []):
            data['role'] = "admin"
            data['level'] = ROLE_LEVELS["admin"]
        else:
            # 检查是否是关联社团的管理员或部长
            for clubid in activity.get('clubs', []):
                if clubid in clubs:
                    club = clubs[clubid]
                    if stuid in club.get('admins', []):
                        # 如果已经有更高级别角色，不覆盖
                        if data['level'] < ROLE_LEVELS["club_admin"]:
                            data['role'] = "club_admin"
                            data['level'] = ROLE_LEVELS["club_admin"]
                    elif stuid in club.get('minister', []):
                        if data['level'] < ROLE_LEVELS["club_minister"]:
                            data['role'] = "club_minister"
                            data['level'] = ROLE_LEVELS["club_minister"]

        addStuCache_Activities(stuid, activity['activityid'], data)


def load_club_views():
    """启动时加载社团访问热度"""
    global _club_view_counts
    data = activers.dataRead("club_views")
    if isinstance(data, dict):
        _club_view_counts = data
        print(f"[INFO] 已加载 {len(_club_view_counts)} 个社团的访问热度数据")
    else:
        _club_view_counts = {}
        print("[INFO] 未找到社团访问热度数据，初始化为空")


def save_club_views(force=False) -> bool:
    """保存社团访问热度到磁盘"""
    global _last_view_save_time
    current_time = time.time()
    if not force and (current_time - _last_view_save_time) < VIEW_SAVE_INTERVAL:
        return False
    if activers.dataWrite("club_views", _club_view_counts):
        _last_view_save_time = current_time
        print(f"[INFO] 社团访问热度已保存")
        return True
    return False


def init(base_dir="base", max_threads=4):
    """
    初始化：读取数据、构建索引
    """
    global clubs, activities, due_stu_cache, due_clubs_cache, _completed_tasks, _total_tasks
    global _initialized

    _completed_tasks = 0
    _total_tasks = 0

    base_path = os.path.join(os.getcwd(), base_dir)
    if not os.path.exists(base_path):
        raise FileNotFoundError(f"缺少基础数据文件夹\"{base_path}\"，检查运行目录！")

    # 导入你的数据读取模块
    tclubs = activers.dataRead("clubs")
    for c in tclubs:
        clubs[c['clubid']] = c
    print(f"已读取 {len(tclubs)} 个社团数据")

    tactivities = activers.dataRead("activities")
    for a in tactivities:
        activities[a['activityid']] = a
    print(f"已读取 {len(tactivities)} 个活动数据")

    due_stu_cache.clear()
    due_clubs_cache.clear()

    # 计算总任务数 - 修正版
    total_tasks = 0
    for club in clubs.values():
        total_tasks += len(club.get('members', []))

    for activity in activities.values():
        total_tasks += len(activity.get('clubs', []))

        # 计算活动的实际唯一成员数（包括来自社团的成员）
        all_members = set(activity.get('members', []))
        for clubid in activity.get('clubs', []):
            if clubid in clubs:
                all_members.update(clubs[clubid].get('members', []))
        total_tasks += len(all_members)

    _total_tasks = total_tasks

    if _total_tasks == 0:
        print("没有可处理的数据，跳过索引建立。")
        _initialized = True
        return

    print(f"正在建立索引，共 {_total_tasks} 个任务...")
    print(f"[{'□' * 20}]   0.0% ", end='', flush=True)

    # 构建社团索引
    futures = []
    with ThreadPoolExecutor(max_workers=max_threads) as executor:
        for club in clubs.values():
            for stuid in club.get('members', []):
                futures.append(executor.submit(process_club_member, club, stuid))
        for future in as_completed(futures):
            try:
                future.result()
            except Exception as e:
                print(f"\n[警告] 处理社团成员时出错: {e}")

    # 构建活动索引
    futures = []
    with ThreadPoolExecutor(max_workers=max_threads) as executor:
        for activity in activities.values():
            futures.append(executor.submit(process_activity, activity))
        for future in as_completed(futures):
            try:
                future.result()
            except Exception as e:
                print(f"\n[警告] 处理活动时出错: {e}")

    print(f"\n个人、社团及活动索引建立完毕")
    _initialized = True
    mark_stats_dirty()

    # 加载社团访问热度
    load_club_views()


# ==================== 新增功能：数据访问接口 ====================

def get_all_clubs() -> List[Dict]:
    """获取所有社团数据，并附带热度"""
    return inject_club_views(list(clubs.values()))


def get_all_activities() -> List[Dict]:
    """获取所有活动数据"""
    return list(activities.values())


def get_uptime() -> str:
    """获取服务运行时间"""
    seconds = time.time() - _start_time
    mins, sec = divmod(seconds, 60)
    hours, mins = divmod(mins, 60)
    return f"{int(hours)}h {int(mins)}m {int(sec)}s"


def is_initialized() -> bool:
    """检查索引是否已初始化"""
    return _initialized


def search(query: str, search_type: str = "all") -> Dict:
    """
    全局搜索功能
    :param query: 搜索关键词
    :param search_type: 搜索类型 (club, activity, all)
    :return: 包含匹配结果的字典
    """
    results = {"clubs": [], "activities": []}
    query = query.lower()

    # 搜索社团
    if search_type in ["all", "club"]:
        for club in clubs.values():
            if (query in club['name'].lower() or
                    query in club.get('description', '').lower() or
                    any(query in tag.lower() for tag in club.get('tags', []))):
                results["clubs"].append(club)

    # 搜索活动
    if search_type in ["all", "activity"]:
        for activity in activities.values():
            if (query in activity['name'].lower() or
                    query in activity.get('description', '').lower() or
                    any(query in tag.lower() for tag in activity.get('tags', []))):
                results["activities"].append(activity)

    return results


def get_last_save_time() -> str:
    """获取上次保存时间"""
    if _last_save_time == 0:
        return "从未保存"
    return time.strftime("%Y-%m-%d %H:%M:%S", time.localtime(_last_save_time))


def get_stats_last_update() -> Dict[str, str]:
    """获取统计信息上次更新时间"""
    return {
        "clubs": time.strftime("%Y-%m-%d %H:%M:%S", time.localtime(_last_club_stats_update)) if _last_club_stats_update > 0 else "未更新",
        "activities": time.strftime("%Y-%m-%d %H:%M:%S", time.localtime(_last_activity_stats_update)) if _last_activity_stats_update > 0 else "未更新"
    }


def mark_stats_dirty():
    """标记统计信息需要更新"""
    global _stats_dirty
    with _stats_lock:
        _stats_dirty = True


def mark_data_changed():
    """标记数据已更改"""
    global _data_changed
    with _save_lock:
        _data_changed = True


def is_data_changed() -> bool:
    """检查数据是否已更改"""
    with _save_lock:
        return _data_changed


def get_club_statistics(force_update=False) -> Dict:
    """获取社团统计信息"""
    global _club_stats, _last_club_stats_update, _stats_dirty

    current_time = time.time()

    # 检查是否需要强制更新或达到更新间隔
    needs_update = force_update or _stats_dirty or not _club_stats or (
                current_time - _last_club_stats_update) > CLUB_STATS_UPDATE_INTERVAL

    if needs_update:
        with _stats_lock:
            # 再次检查，避免并发问题
            if force_update or _stats_dirty or not _club_stats or (
                    current_time - _last_club_stats_update) > CLUB_STATS_UPDATE_INTERVAL:
                # 计算统计信息
                total = len(clubs)
                registered = 0
                active = 0

                for club in clubs.values():
                    if club['status'] >= 1:  # 已入驻 (1:入驻, 2-4:活动积极)
                        registered += 1
                    if 2 <= club['status'] <= 4:  # 活动积极
                        active += 1

                _club_stats = {
                    "total": total,
                    "registered": registered,
                    "active": active
                }
                _last_club_stats_update = current_time
                _stats_dirty = False

    return _club_stats


def get_activity_statistics(force_update=False) -> Dict:
    """获取活动统计信息"""
    global _activity_stats, _last_activity_stats_update

    current_time = time.time()

    # 检查是否需要强制更新或达到更新间隔
    needs_update = force_update or not _activity_stats or (
                current_time - _last_activity_stats_update) > ACTIVITY_STATS_UPDATE_INTERVAL

    if needs_update:
        with _stats_lock:
            # 再次检查，避免并发问题
            if force_update or not _activity_stats or (
                    current_time - _last_activity_stats_update) > ACTIVITY_STATS_UPDATE_INTERVAL:
                # 计算统计信息
                total = len(activities)
                published = 0
                ongoing = 0
                upcoming = 0
                completed = 0
                current_time_ts = current_time

                for activity in activities.values():
                    if activity['status'] != 1:  # 只统计已发布的活动
                        continue

                    published += 1
                    act_time = activity.get('acttime', 0)
                    end_time = activity.get('endtime', 0)

                    if not act_time or not end_time:
                        continue

                    if current_time_ts < act_time:
                        upcoming += 1
                    elif current_time_ts > end_time:
                        completed += 1
                    else:
                        ongoing += 1

                _activity_stats = {
                    "total": total,
                    "published": published,
                    "ongoing": ongoing,
                    "upcoming": upcoming,
                    "completed": completed
                }
                _last_activity_stats_update = current_time

    return _activity_stats


def save_to_disk() -> bool:
    """将当前内存数据保存到磁盘"""
    return save_to_disk_if_changed(force=True)


def save_to_disk_if_changed(force=False) -> bool:
    """仅在数据更改时将当前内存数据保存到磁盘"""
    global _last_save_time, _data_changed

    with _save_lock:
        # 检查是否需要保存
        if not force and not _data_changed:
            print(f"[INFO] 数据无变更，跳过保存")
            return False

        try:
            # 保存社团数据
            clubs_list = list(clubs.values())
            activers.dataWrite("clubs", clubs_list)

            # 保存活动数据
            activities_list = list(activities.values())
            activers.dataWrite("activities", activities_list)

            # 保存归档活动
            old_activities_list = list(old_activities.values())
            if old_activities_list:
                activers.dataWrite("oldactivities", old_activities_list)

            _last_save_time = time.time()
            _data_changed = False  # 重置数据更改标志
            print(f"[INFO] 数据已成功保存到磁盘 (时间: {get_last_save_time()})")
            return True
        except Exception as e:
            print(f"[ERROR] 数据保存失败: {str(e)}")
            return False


def _auto_save_thread():
    """自动保存线程"""
    while _background_threads_running:
        time.sleep(AUTO_SAVE_INTERVAL)
        if _background_threads_running:
            save_to_disk_if_changed()
            save_club_views()  # 自动保存热度


def _stats_update_thread():
    """统计信息更新线程"""
    while _background_threads_running:
        time.sleep(60)  # 每分钟检查一次

        current_time = time.time()

        # 检查是否需要更新社团统计
        if (not _club_stats or (
                current_time - _last_club_stats_update) > CLUB_STATS_UPDATE_INTERVAL) and _background_threads_running:
            try:
                get_club_statistics()
                print(f"[INFO] 社团统计已自动更新")
            except Exception as e:
                print(f"[WARNING] 社团统计更新失败: {str(e)}")

        # 检查是否需要更新活动统计
        if (not _activity_stats or (
                current_time - _last_activity_stats_update) > ACTIVITY_STATS_UPDATE_INTERVAL) and _background_threads_running:
            try:
                get_activity_statistics()
                print(f"[INFO] 活动统计已自动更新")
            except Exception as e:
                print(f"[WARNING] 活动统计更新失败: {str(e)}")


def _archive_old_activities_thread():
    """归档旧活动线程"""
    while _background_threads_running:
        time.sleep(24 * 3600)  # 每天检查一次
        if _background_threads_running:
            try:
                archive_old_activities()
                print(f"[INFO] 旧活动已自动归档")
            except Exception as e:
                print(f"[WARNING] 旧活动归档失败: {str(e)}")


def archive_old_activities():
    """将创建时间超过3年的活动归档"""
    global activities, old_activities

    with _archive_lock:
        current_time = time.time()
        archived_count = 0

        # 遍历所有活动，找出需要归档的
        to_archive = []
        for activityid, activity in activities.items():
            create_time = activity.get('create_time', 0)
            if current_time - create_time > ARCHIVE_OLDER_THAN:
                to_archive.append(activityid)

        # 执行归档
        for activityid in to_archive:
            old_activities[activityid] = activities.pop(activityid)
            archived_count += 1

        if archived_count > 0:
            print(f"[INFO] 已归档 {archived_count} 个超过3年的活动")
            mark_data_changed()
            # 重新初始化索引
            init()
        else:
            print(f"[INFO] 无需要归档的旧活动")


def start_background_services():
    """启动后台服务线程（自动保存、统计更新和活动归档）"""
    global _background_threads_running
    _background_threads_running = True

    # 启动自动保存线程
    save_thread = threading.Thread(target=_auto_save_thread, daemon=True)
    save_thread.start()

    # 启动统计更新线程
    stats_thread = threading.Thread(target=_stats_update_thread, daemon=True)
    stats_thread.start()

    # 启动活动归档线程
    archive_thread = threading.Thread(target=_archive_old_activities_thread, daemon=True)
    archive_thread.start()

    print("[INFO] 已启动后台服务线程（自动保存、统计更新和活动归档）")


def stop_background_services():
    """停止后台服务线程"""
    global _background_threads_running
    _background_threads_running = False
    print("[INFO] 已停止后台服务线程")


# ==================== 新增功能：筛选接口 ====================

def filter_clubs(
        name: str = "",
        tags: List[str] = None,
        status: Optional[int] = None,
        min_members: Optional[int] = None,
        max_members: Optional[int] = None,
        min_points: Optional[int] = None,
        max_points: Optional[int] = None
) -> List[Dict]:
    """
    筛选符合条件的社团
    """
    if tags is None:
        tags = []

    filtered = []

    for club in clubs.values():
        # 检查名称
        if name and name not in club['name'].lower():
            continue

        # 检查标签
        if tags:
            club_tags = [t.lower() for t in club.get('tags', [])]
            if not any(tag in club_tags for tag in tags):
                continue

        # 检查状态
        if status is not None and club['status'] != status:
            continue

        # 检查成员数
        member_count = len(club.get('members', []))
        if min_members is not None and member_count < min_members:
            continue
        if max_members is not None and member_count > max_members:
            continue

        # 检查积分
        points = club.get('points', 0)
        if min_points is not None and points < min_points:
            continue
        if max_points is not None and points > max_points:
            continue

        filtered.append(club)

    return inject_club_views(filtered)


def filter_activities(
        name: str = "",
        tags: List[str] = None,
        status: Optional[int] = None,
        activity_type: Optional[int] = None,
        location: Optional[int] = None,
        start_time: Optional[int] = None,
        end_time: Optional[int] = None
) -> List[Dict]:
    """
    筛选符合条件的活动
    """
    if tags is None:
        tags = []

    filtered = []
    current_time = time.time()

    for activity in activities.values():
        # 检查名称
        if name and name not in activity['name'].lower():
            continue

        # 检查标签
        if tags:
            activity_tags = [t.lower() for t in activity.get('tags', [])]
            if not any(tag in activity_tags for tag in tags):
                continue

        # 检查状态
        if status is not None and activity['status'] != status:
            continue

        # 检查类型
        if activity_type is not None and activity.get('type', 0) != activity_type:
            continue

        # 检查地点
        if location is not None and activity.get('location', 0) != location:
            continue

        # 检查时间范围
        act_time = activity.get('acttime', 0)
        end_time_activity = activity.get('endtime', 0)

        if start_time is not None and (act_time < start_time or end_time_activity < start_time):
            continue
        if end_time is not None and (act_time > end_time or end_time_activity > end_time):
            continue

        filtered.append(activity)

    return filtered

# ==================== 热度统计接口 ====================

def get_club_view_count(clubid: str) -> int:
    """获取指定社团的访问热度"""
    return _club_view_counts.get(clubid, 0)


def get_all_club_view_counts() -> Dict[str, int]:
    """获取所有社团的访问热度"""
    return _club_view_counts.copy()


# ==================== 原有查询接口 ====================

def get_student_info(stuid: str) -> Dict[str, Any]:
    """获取学生参与的社团和活动"""
    return due_stu_cache.get(stuid, {
        "basic": {},
        "clubs": {},
        "activities": {},
    })


def get_club_activities(clubid: str) -> Dict[str, Any]:
    """获取社团关联的活动"""
    return due_clubs_cache.get(clubid, {
        "activities": {}
    })


def get_club_info(clubid: str,addview : bool=False) -> Dict[str, Any]:
    """获取社团原始信息，并记录访问热度，返回时附带 views 字段"""
    global _club_view_counts
    club = clubs.get(clubid, {})
    if club:
        with _stats_lock:
            _club_view_counts[clubid] = _club_view_counts.get(clubid, 0) + int(addview)
        # 注入 views 字段（不修改原始数据，返回副本）
        club_with_views = club.copy()
        club_with_views['views'] = _club_view_counts.get(clubid, 0)
        return club_with_views
    return {}

def inject_club_views(clubs_list: List[Dict]) -> List[Dict]:
    """为社团列表中的每个社团注入 views 字段"""
    result = []
    for club in clubs_list:
        club_with_views = club.copy()
        club_with_views['views'] = _club_view_counts.get(club['clubid'], 0)
        result.append(club_with_views)
    return result

def get_activity_info(activityid: str) -> Dict[str, Any]:
    """获取活动原始信息"""
    return activities.get(activityid, {})