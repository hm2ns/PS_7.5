@ -0,0 +1,744 @@
# 社团活动服务系统使用说明文档

## 1. 系统概述

社团活动服务系统是一个专为学生综合服务平台设计的后端服务，用于管理和提供社团及活动相关信息。系统采用内存存储结合定时持久化策略，提供高性能的数据访问能力，同时确保数据安全。

### 核心功能
- 社团信息管理（添加、更新、查询）
- 活动信息管理（添加、更新、查询）
- 学生参与信息关联
- 全局搜索功能
- 统计信息展示
- 数据自动保存与恢复

### 系统架构
- **前端交互层**：提供RESTful API接口
- **业务逻辑层**：处理数据验证、转换和业务规则
- **数据存储层**：内存缓存 + 定时持久化到JSON文件
- **后台服务**：自动统计更新和数据保存

## 2. 安装与部署

### 2.1 环境要求

| 组件 | 版本要求 | 说明 |
|------|----------|------|
| Python | 3.7+ | 推荐使用3.8或更高版本 |
| Flask | 2.0+ | Web框架 |
| 操作系统 | Windows/Linux/MacOS | 跨平台支持 |

### 2.2 安装步骤

1. **克隆代码仓库**
   ```bash
   git clone https://github.com/your-repo/student-club-activity-service.git
   cd student-club-activity-service
   ```

2. **创建虚拟环境（推荐）**
   ```bash
   python -m venv venv
   source venv/bin/activate  # Linux/MacOS
   venv\Scripts\activate    # Windows
   ```

3. **安装依赖**
   ```bash
   pip install flask
   ```

4. **创建数据目录结构**
   ```bash
   mkdir -p base
   touch base/clubs.json
   touch base/activities.json
   echo "[]" > base/clubs.json
   echo "[]" > base/activities.json
   ```

### 2.3 启动服务

```bash
python server.py
```

默认服务将运行在 `http://127.0.0.1:8188`

### 2.4 停止服务

直接按 `Ctrl+C` 终止服务进程即可。系统会自动保存当前数据到磁盘。

## 3. 配置说明

### 3.1 配置文件

系统没有单独的配置文件，主要配置通过以下方式实现：

1. **服务端口**：修改 `server.py` 中的 `app.run(port=8188)` 行
2. **数据目录**：修改 `server.py` 和 `activers.py` 中的 `base_dir` 设置
3. **自动保存间隔**：修改 `indexer.py` 中的 `AUTO_SAVE_INTERVAL` 常量
4. **统计更新间隔**：修改 `indexer.py` 中的 `CLUB_STATS_UPDATE_INTERVAL` 和 `ACTIVITY_STATS_UPDATE_INTERVAL` 常量

### 3.2 环境变量

系统支持以下环境变量：

| 环境变量 | 默认值 | 说明 |
|----------|--------|------|
| `FLASK_DEBUG` | 1 | 是否启用调试模式（1=启用，0=禁用） |
| `SERVER_HOST` | 127.0.0.1 | 服务监听地址 |
| `SERVER_PORT` | 8188 | 服务监听端口 |

示例（Linux/MacOS）：
```bash
export FLASK_DEBUG=0
export SERVER_HOST=0.0.0.0
export SERVER_PORT=8080
python server.py
```

## 4. 基本使用指南

### 4.1 初始化数据

首次启动服务时，系统会自动读取 `base/clubs.json` 和 `base/activities.json` 文件，如果文件为空或不存在，将初始化为空数据集。

### 4.2 添加社团

使用POST请求添加新社团：

```bash
curl -X POST http://127.0.0.1:8188/club \
  -H "Content-Type: application/json" \
  -d '{
    "name": "编程爱好者协会",
    "description": "专注于编程技术学习与交流",
    "tags": ["编程", "技术", "开发"],
    "creator": "20200001",
    "members": ["20200001", "20200002"],
    "admins": ["20200001"]
  }'
```

### 4.3 添加活动

使用POST请求添加新活动：

```bash
curl -X POST http://127.0.0.1:8188/activity \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Python编程入门",
    "description": "Python基础语法学习",
    "tags": ["Python", "编程"],
    "type": 0,
    "location": 0,
    "creator": "20200001",
    "acttime": 1690000000,
    "endtime": 1690003600,
    "clubs": ["club_xxxxxx"],
    "members": ["20200001", "20200002"],
    "admins": ["20200001"]
  }'
```

### 4.4 搜索功能

搜索包含"编程"关键词的社团和活动：

```bash
curl "http://127.0.0.1:8188/search?q=编程"
```

只搜索活动：

```bash
curl "http://127.0.0.1:8188/search?q=编程&type=activity"
```

### 4.5 查看统计信息

查看社团统计信息：

```bash
curl "http://127.0.0.1:8188/stats/clubs"
```

查看活动统计信息：

```bash
curl "http://127.0.0.1:8188/stats/activities"
```

查看所有统计信息：

```bash
curl "http://127.0.0.1:8188/stats"
```

## 5. API详细参考

### 5.1 社团管理

#### 添加社团 (POST /club)

**描述**：创建新社团

**请求参数** (JSON Body):
- `name` (必需): 社团名称
- `description` (可选): 社团描述
- `logo` (可选): 社团Logo URL
- `cover` (可选): 社团封面URL
- `tags` (可选): 标签列表
- `creator` (可选): 创建者ID
- `members` (可选): 成员列表
- `admins` (可选): 管理员列表
- `minister` (可选): 部长列表

**示例请求**：
```json
{
  "name": "摄影协会",
  "description": "热爱摄影的同学聚集地",
  "tags": ["摄影", "艺术"],
  "creator": "20200001",
  "members": ["20200001", "20200002"],
  "admins": ["20200001"]
}
```

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "clubid": "club_abc123...",
    "name": "摄影协会",
    "description": "热爱摄影的同学聚集地",
    "tags": ["摄影", "艺术"],
    "status": 1,
    "creator": "20200001",
    "create_time": 1690000000,
    "update_time": 1690000000,
    "members": ["20200001", "20200002"],
    "admins": ["20200001"],
    "minister": [],
    "logo": "",
    "cover": ""
  }
}
```

#### 更新社团 (POST /club/{clubid}/update)

**描述**：更新社团信息

**请求参数** (JSON Body):
- 任意可更新字段（除`clubid`和`create_time`外）

**示例请求**：
```json
{
  "description": "更新后的社团描述",
  "tags": ["新标签", "摄影"],
  "status": 2
}
```

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "更新后的完整社团信息"
  }
}
```

#### 获取社团信息 (GET /club/{clubid})

**描述**：获取指定社团的详细信息

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "clubid": "club_abc123...",
    "name": "摄影协会",
    "description": "热爱摄影的同学聚集地",
    "tags": ["摄影", "艺术"],
    "status": 1,
    "creator": "20200001",
    "create_time": 1690000000,
    "update_time": 1690000000,
    "members": ["20200001", "20200002"],
    "admins": ["20200001"],
    "minister": [],
    "logo": "",
    "cover": ""
  }
}
```

#### 获取社团活动 (GET /club/{clubid}/activities)

**描述**：获取指定社团关联的所有活动

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "activities": {
      "act_123...": {
        "activityid": "act_123..."
      },
      "act_456...": {
        "activityid": "act_456..."
      }
    }
  }
}
```

### 5.2 活动管理

#### 添加活动 (POST /activity)

**描述**：创建新活动

**请求参数** (JSON Body):
- `name` (必需): 活动名称
- `clubs` (必需): 关联社团ID列表
- `description` (可选): 活动描述
- `logo` (可选): 活动Logo URL
- `cover` (可选): 活动封面URL
- `tags` (可选): 标签列表
- `type` (可选): 活动类型 (0普通/1官方)
- `location` (可选): 活动地点 (0校内/1校外/2线上)
- `creator` (可选): 创建者ID
- `acttime` (可选): 活动开始时间（时间戳）
- `endtime` (可选): 活动结束时间（时间戳）
- `members` (可选): 参与成员列表
- `admins` (可选): 活动管理员列表

**示例请求**：
```json
{
  "name": "摄影技巧分享会",
  "description": "分享摄影技巧和经验",
  "tags": ["摄影", "技巧"],
  "type": 0,
  "location": 0,
  "creator": "20200001",
  "acttime": 1690000000,
  "endtime": 1690003600,
  "clubs": ["club_abc123..."],
  "members": ["20200001", "20200002"],
  "admins": ["20200001"]
}
```

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "activityid": "act_abc123...",
    "name": "摄影技巧分享会",
    "description": "分享摄影技巧和经验",
    "tags": ["摄影", "技巧"],
    "status": 0,
    "type": 0,
    "location": 0,
    "creator": "20200001",
    "acttime": 1690000000,
    "create_time": 1690000000,
    "update_time": 1690000000,
    "endtime": 1690003600,
    "clubs": ["club_abc123..."],
    "members": ["20200001", "20200002"],
    "admins": ["20200001"],
    "comments": [],
    "logo": "",
    "cover": ""
  }
}
```

#### 更新活动 (POST /activity/{activityid}/update)

**描述**：更新活动信息

**请求参数** (JSON Body):
- 任意可更新字段（除`activityid`和`create_time`外）

**示例请求**：
```json
{
  "status": 1,
  "description": "更新后的活动描述"
}
```

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "更新后的完整活动信息"
  }
}
```

#### 获取活动信息 (GET /activity/{activityid})

**描述**：获取指定活动的详细信息

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "activityid": "act_abc123...",
    "name": "摄影技巧分享会",
    "description": "分享摄影技巧和经验",
    "tags": ["摄影", "技巧"],
    "status": 0,
    "type": 0,
    "location": 0,
    "creator": "20200001",
    "acttime": 1690000000,
    "create_time": 1690000000,
    "update_time": 1690000000,
    "endtime": 1690003600,
    "clubs": ["club_abc123..."],
    "members": ["20200001", "20200002"],
    "admins": ["20200001"],
    "comments": [],
    "logo": "",
    "cover": ""
  }
}
```

### 5.3 学生信息

#### 获取学生信息 (GET /student/{stuid})

**描述**：获取指定学生的参与信息

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "basic": {},
    "clubs": {
      "club_abc123...": {
        "clubid": "club_abc123...",
        "role": "admin",
        "level": 9
      }
    },
    "activities": {
      "act_abc123...": {
        "activityid": "act_abc123...",
        "role": "member",
        "level": 1
      }
    }
  }
}
```

### 5.4 搜索功能

#### 全局搜索 (GET /search)

**描述**：搜索社团和活动

**查询参数**:
- `q` (必需): 搜索关键词
- `type` (可选): 搜索类型 (club/activity/all, 默认all)

**示例请求**：
```
GET /search?q=摄影&type=all
```

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "clubs": [
      {
        "clubid": "club_abc123...",
        "name": "摄影协会",
        "description": "热爱摄影的同学聚集地",
        "tags": ["摄影", "艺术"]
      }
    ],
    "activities": [
      {
        "activityid": "act_abc123...",
        "name": "摄影技巧分享会",
        "description": "分享摄影技巧和经验",
        "tags": ["摄影", "技巧"]
      }
    ]
  }
}
```

### 5.5 统计功能

#### 社团统计 (GET /stats/clubs)

**描述**：获取社团统计信息

**查询参数**:
- `force` (可选): 是否强制立即更新统计，默认false

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "total": 25,
    "registered": 20,
    "active": 15
  }
}
```

#### 活动统计 (GET /stats/activities)

**描述**：获取活动统计信息

**查询参数**:
- `force` (可选): 是否强制立即更新统计，默认false

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "total": 45,
    "published": 40,
    "ongoing": 10,
    "upcoming": 15,
    "completed": 15
  }
}
```

#### 全部统计 (GET /stats)

**描述**：获取所有统计信息

**查询参数**:
- `force` (可选): 是否强制立即更新所有统计，默认false

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "clubs": {
      "total": 25,
      "registered": 20,
      "active": 15
    },
    "activities": {
      "total": 45,
      "published": 40,
      "ongoing": 10,
      "upcoming": 15,
      "completed": 15
    }
  }
}
```

### 5.6 系统功能

#### 服务状态 (GET /status)

**描述**：获取服务运行状态

**成功响应**：
```json
{
  "status": "success",
  "data": {
    "service": "社团活动服务",
    "version": "1.0.0",
    "uptime": "2h 30m 15s",
    "club_count": 25,
    "activity_count": 45,
    "index_initialized": true,
    "last_save": "2023-08-15 14:30:25",
    "stats_last_update": {
      "clubs": "2023-08-15 08:30:25",
      "activities": "2023-08-15 14:00:25"
    }
  }
}
```

#### 手动保存 (GET /save)

**描述**：手动触发数据保存到磁盘

**成功响应**：
```json
{
  "status": "success",
  "message": "数据已成功保存到磁盘"
}
```

#### 根路径 (GET /)

**描述**：获取API概览

**成功响应**：
```json
{
  "status": "success",
  "message": "社团活动服务 API",
  "endpoints": [
    "/club - POST 添加社团",
    "/club/<clubid>/update - POST 更新社团",
    "/activity - POST 添加活动",
    "/activity/<activityid>/update - POST 更新活动",
    "/search?q=keyword&type=all - GET 全局搜索",
    "/status - GET 服务状态",
    "/stats/clubs - GET 社团统计",
    "/stats/activities - GET 活动统计",
    "/stats - GET 全部统计",
    "/save - GET 手动保存数据",
    "/student/<stuid> - GET 学生信息",
    "/club/<clubid> - GET 社团信息",
    "/club/<clubid>/activities - GET 社团活动",
    "/activity/<activityid> - GET 活动信息"
  ]
}
```

## 6. 常见问题解答

### 6.1 数据安全问题

**问**：系统崩溃会导致数据丢失吗？

**答**：系统采用双重数据保护机制：
1. 每次数据变更后会立即写入内存并触发保存到磁盘
2. 后台服务每5分钟自动检查并保存数据
即使服务意外终止，最多只会丢失5分钟内的数据变更。

### 6.2 性能问题

**问**：数据量增大后会影响性能吗？

**答**：系统设计考虑了性能因素：
- 使用内存存储，提供快速访问
- 索引构建采用多线程处理
- 搜索功能经过优化，支持大数据量
对于超过10万条记录的场景，建议考虑迁移到专业数据库系统。

### 6.3 部署问题

**问**：如何在生产环境部署？

**答**：生产环境部署建议：
1. 使用Gunicorn或uWSGI替代Flask内置服务器
2. 配置Nginx作为反向代理
3. 设置systemd服务实现开机自启
4. 定期备份base目录下的数据文件

示例systemd服务文件（/etc/systemd/system/club-service.service）：
```
[Unit]
Description=Student Club Activity Service
After=network.target

[Service]
User=www-data
WorkingDirectory=/path/to/your/app
ExecStart=/path/to/venv/bin/python /path/to/your/app/server.py
Restart=always

[Install]
WantedBy=multi-user.target
```

### 6.4 数据格式问题

**问**：时间戳应该如何表示？

**答**：系统使用Unix时间戳（秒级），例如：
- 2023-07-22 00:00:00 对应 1689955200
- 2023-07-22 23:59:59 对应 1690041599

可以使用在线工具或编程语言内置函数进行转换。

### 6.5 统计更新问题

**问**：统计信息为什么没有立即更新？

**答**：系统采用智能更新策略：
- 社团统计：每6小时自动更新一次
- 活动统计：每30分钟自动更新一次
- 当数据变更时标记为"dirty"，下次请求时立即更新
如需立即更新，可在请求中添加`?force=true`参数。

## 7. 附录

### 7.1 状态码说明

| 状态码 | 说明 |
|--------|------|
| 200 | 请求成功 |
| 400 | 请求参数错误 |
| 404 | 资源未找到 |
| 500 | 服务器内部错误 |

### 7.2 社团状态说明

| 状态值 | 说明 |
|--------|------|
| -2 | 被删除 |
| -1 | 禁止活动 |
| 0 | 未入驻 |
| 1 | 已入驻 |
| 2~4 | 活动积极（数值越高表示越活跃） |

### 7.3 活动状态说明

| 状态值 | 说明 |
|--------|------|
| -2 | 被删除 |
| -1 | 禁止活动 |
| 0 | 未发布 |
| 1 | 已发布 |

### 7.4 活动类型说明

| 类型值 | 说明 |
|--------|------|
| 0 | 普通活动 |
| 1 | 官方活动 |

### 7.5 活动地点说明

| 地点值 | 说明 |
|--------|------|
| 0 | 校内 |
| 1 | 校外 |
| 2 | 仅线上 |


# 社团活动服务系统使用说明文档 (v1.1.0)

## 1. 新增功能概述

本版本在原有系统基础上增加了以下重要功能：

1. **条件筛选接口**：支持通过多种条件筛选社团和活动
2. **活动归档机制**：自动将创建时间超过3年的活动归档
3. **智能数据保存**：仅在数据发生变更时才执行保存操作
4. **增强的状态监控**：显示数据是否已更改

## 2. 新增API接口说明

### 2.1 社团筛选 (GET /clubs/filter)

**描述**：通过条件筛选符合条件的社团列表

**查询参数**:
- `name` (可选): 社团名称关键字（不区分大小写）
- `tags` (可选): 标签列表，多个标签用逗号分隔
- `status` (可选): 社团状态（-2,-1,0,1,2,3,4）
- `min_members` (可选): 最小成员数量
- `max_members` (可选): 最大成员数量

**示例请求**：
```
GET /clubs/filter?name=编程&tags=技术,开发&status=1&min_members=10
```

**成功响应**：
```json
{
  "status": "success",
  "data": [
    {
      "clubid": "club_abc123...",
      "name": "编程爱好者协会",
      "description": "专注于编程技术学习与交流",
      "tags": ["编程", "技术", "开发"],
      "status": 1,
      "creator": "20200001",
      "create_time": 1690000000,
      "update_time": 1690000000,
      "members": ["20200001", "20200002", "..."],
      "admins": ["20200001"],
      "minister": [],
      "logo": "",
      "cover": ""
    },
    {
      "clubid": "club_def456...",
      "name": "高级编程俱乐部",
      "description": "高级编程技术研究",
      "tags": ["编程", "高级"],
      "status": 2,
      "creator": "20200003",
      "create_time": 1680000000,
      "update_time": 1680000000,
      "members": ["20200003", "20200004", "..."],
      "admins": ["20200003"],
      "minister": ["20200004"],
      "logo": "",
      "cover": ""
    }
  ]
}
```

### 2.2 活动筛选 (GET /activities/filter)

**描述**：通过条件筛选符合条件的活动列表

**查询参数**:
- `name` (可选): 活动名称关键字（不区分大小写）
- `tags` (可选): 标签列表，多个标签用逗号分隔
- `status` (可选): 活动状态（-2,-1,0,1）
- `type` (可选): 活动类型（0普通/1官方）
- `location` (可选): 活动地点（0校内/1校外/2线上）
- `start_time` (可选): 活动开始时间戳（筛选开始时间在此之后的活动）
- `end_time` (可选): 活动结束时间戳（筛选结束时间在此之前的活动）

**示例请求**：
```
GET /activities/filter?name=摄影&tags=摄影&status=1&type=0&location=0&start_time=1690000000&end_time=1700000000
```

**成功响应**：
```json
{
  "status": "success",
  "data": [
    {
      "activityid": "act_abc123...",
      "name": "摄影技巧分享会",
      "description": "分享摄影技巧和经验",
      "tags": ["摄影", "技巧"],
      "status": 1,
      "type": 0,
      "location": 0,
      "creator": "20200001",
      "acttime": 1690000000,
      "create_time": 1690000000,
      "update_time": 1690000000,
      "endtime": 1690003600,
      "clubs": ["club_abc123..."],
      "members": ["20200001", "20200002", "..."],
      "admins": ["20200001"],
      "comments": [],
      "logo": "",
      "cover": ""
    },
    {
      "activityid": "act_def456...",
      "name": "校园摄影大赛",
      "description": "校园摄影比赛活动",
      "tags": ["摄影", "比赛"],
      "status": 1,
      "type": 1,
      "location": 0,
      "creator": "20200005",
      "acttime": 1695000000,
      "create_time": 1690000000,
      "update_time": 1690000000,
      "endtime": 1695003600,
      "clubs": ["club_abc123...", "club_def456..."],
      "members": ["20200001", "20200002", "..."],
      "admins": ["20200005"],
      "comments": [],
      "logo": "",
      "cover": ""
    }
  ]
}
```

## 3. 系统优化说明

### 3.1 活动归档机制

**工作原理**：
- 系统会自动检查所有活动的创建时间
- 创建时间超过3年的活动将被移入`oldactivities.json`文件
- 归档的活动不再参与索引构建和统计计算
- 每天自动执行一次归档操作

**优势**：
- 减少内存占用，提高系统性能
- 保持活跃数据集的精简，加快查询速度
- 历史数据仍然保留，可随时查阅

### 3.2 智能数据保存

**工作原理**：
- 添加了数据变更标志位`_data_changed`
- 只有在数据发生变更时（添加/更新社团或活动）才设置该标志
- 自动保存和手动保存操作仅在标志为true时执行保存
- 保存成功后自动重置标志位

**优势**：
- 减少不必要的磁盘I/O操作
- 延长存储设备寿命
- 提高系统响应速度
- 避免无意义的文件修改时间更新

### 3.3 增强的状态监控

**更新内容**：
- `/status` API增加了`data_changed`字段
- 显示当前数据是否有未保存的变更
- 更清晰地监控系统状态

**示例响应**：
```json
{
  "status": "success",
  "data": {
    "service": "社团活动服务",
    "version": "1.1.0",
    "uptime": "2h 30m 15s",
    "club_count": 25,
    "activity_count": 45,
    "index_initialized": true,
    "last_save": "2023-08-15 14:30:25",
    "stats_last_update": {
      "clubs": "2023-08-15 08:30:25",
      "activities": "2023-08-15 14:00:25"
    },
    "data_changed": false
  }
}
```

## 4. 部署与配置更新

### 4.1 新增配置项

| 配置项 | 位置 | 说明 |
|--------|------|------|
| `ARCHIVE_OLDER_THAN` | indexer.py | 活动归档时间阈值（默认3年） |
| `_data_changed` | indexer.py | 数据变更标志位 |

### 4.2 数据目录结构更新

新增`oldactivities.json`文件，用于存储归档的旧活动数据。

```
base/
├── clubs.json
├── activities.json
└── oldactivities.json  # 新增的归档活动文件
```

### 4.3 服务启动流程更新

1. 初始化索引
2. **执行活动归档**（将超过3年的活动移入oldactivities.json）
3. 启动后台服务线程

## 5. 使用示例

### 5.1 筛选拥有10名以上成员的活跃社团

```bash
curl "http://127.0.0.1:8188/clubs/filter?status=2&min_members=10"
```

### 5.2 筛选近期的校内活动

```bash
# 获取当前时间戳
current_time=$(date +%s)
# 计算一周后的时间戳
next_week=$((current_time + 7*24*3600))

curl "http://127.0.0.1:8188/activities/filter?status=1&location=0&start_time=$current_time&end_time=$next_week"
```

### 5.3 检查数据是否需要保存

```bash
curl "http://127.0.0.1:8188/status" | jq '.data.data_changed'
```

### 5.4 手动触发保存（仅在数据有变更时有效）

```bash
curl "http://127.0.0.1:8188/save"
```

## 6. 常见问题解答

### 6.1 活动归档后如何访问？

归档的活动数据保存在`base/oldactivities.json`文件中，但不会通过常规API提供访问。如需访问历史活动数据，需要直接读取该文件或开发专门的API接口。

### 6.2 如何调整活动归档时间？

编辑`indexer.py`文件，修改`ARCHIVE_OLDER_THAN`常量值：
```python
# 例如，将归档时间改为2年
ARCHIVE_OLDER_THAN = 2 * 365 * 24 * 3600  # 2年（秒）
```

### 6.3 为什么有时手动保存显示"数据无变更"？

这是正常现象，表示自上次保存后没有数据变更。系统只会保存实际发生变更的数据，避免不必要的I/O操作。

### 6.4 归档操作会影响服务性能吗？

归档操作设计为低频率（每天一次）且在后台线程执行，对服务性能影响极小。系统会先收集需要归档的活动，然后一次性处理，避免频繁修改数据结构。

## 7. 附录更新

### 7.1 新增API端点

| 端点 | 方法 | 描述 |
|------|------|------|
| `/clubs/filter` | GET | 通过条件筛选社团 |
| `/activities/filter` | GET | 通过条件筛选活动 |

### 7.2 筛选条件说明

**社团筛选条件**：
- name: 名称包含指定关键字
- tags: 至少包含一个指定标签
- status: 精确匹配状态值
- min_members: 成员数大于等于指定值
- max_members: 成员数小于等于指定值

**活动筛选条件**：
- name: 名称包含指定关键字
- tags: 至少包含一个指定标签
- status: 精确匹配状态值
- type: 精确匹配活动类型
- location: 精确匹配活动地点
- start_time: 活动开始时间在此时间戳之后
- end_time: 活动结束时间在此时间戳之前

---

**版本**：1.1.0  
**最后更新**：2023年8月18日