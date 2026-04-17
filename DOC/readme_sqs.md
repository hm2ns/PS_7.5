# API 说明文档（更新版）

## 概述
本API提供广场文章管理和用户通知管理功能。所有请求和响应均使用JSON格式。API设计遵循RESTful原则，使用标准HTTP方法操作资源。

## 基础信息
- **Base URL**: `http://localhost:5000`
- **Content-Type**: `application/json`
- **响应格式**: 所有成功响应返回JSON对象，错误响应返回包含错误信息的JSON对象

## 文章管理API

### 1. 获取文章列表
**GET** `/articles`

获取广场文章列表，支持分页、排序和多种筛选条件，并返回筛选条件下的文章总数等必要信息。

**查询参数**:
- `limit` (可选, int): 每页文章数量，默认10
- `offset` (可选, int): 偏移量，默认0
- `sort` (可选, string): 排序方式，"newest"(默认)或"oldest"
- `category` (可选, string): 文章分类筛选（如"club"、"activity"、"system"等）
- `clubid` (可选, string): 俱乐部ID筛选
- `acid` (可选, string): 活动ID筛选

**成功响应**:
```json
{
  "articles": [
    {
      "id": "art_xxx",
      "title": "文章标题",
      "content": "文章内容",
      "author_id": "作者ID",
      "category": "文章分类",
      "clubid": "俱乐部ID",
      "acid": "活动ID",
      "created_at": 1640995200,
      "updated_at": 1640995200,
      "likes": 0,
      "comments": []
    }
  ],
  "pagination": {
    "total_count": 25,
    "limit": 10,
    "offset": 0,
    "has_more": true
  },
  "filters": {
    "category": "club",
    "clubid": "club_123",
    "acid": null
  }
}
```

### 2. 获取文章详情
**GET** `/articles/{article_id}`

获取指定文章的详细信息。

**路径参数**:
- `article_id`: 文章唯一标识符

**成功响应**:
返回文章详细信息对象（包含分类、clubid、acid等新字段）

### 3. 创建新文章
**POST** `/newarticle`

创建一篇新文章，支持指定分类、clubid和acid。

**请求体**:
```json
{
  "title": "文章标题",
  "content": "文章内容",
  "author_id": "作者ID" (可选，默认"anonymous"),
  "category": "文章分类" (可选，默认"general"),
  "clubid": "俱乐部ID" (可选),
  "acid": "活动ID" (可选)
}
```

**成功响应** (201 Created):
```json
{
  "id": "art_xxx",
  "message": "文章创建成功"
}
```

### 4. 更新文章
**POST** `/articles/{article_id}/update`

更新指定文章的内容和属性。

**路径参数**:
- `article_id`: 文章唯一标识符

**请求体**:
```json
{
  "title": "新标题" (可选),
  "content": "新内容" (可选),
  "category": "新分类" (可选),
  "clubid": "新俱乐部ID" (可选),
  "acid": "新活动ID" (可选)
}
```

### 5. 删除文章
**GET** `/articles/{article_id}/delete`

删除指定文章。

### 6. 添加评论
**POST** `/articles/{article_id}/comment`

为指定文章添加评论，支持回复其他评论。

**路径参数**:
- `article_id`: 文章唯一标识符

**请求体**:
```json
{
  "content": "评论内容",
  "user_id": "用户ID" (可选，默认"anonymous"),
  "reply_to": "被回复的评论ID" (可选)
}
```

**成功响应** (201 Created):
```json
{
  "id": "cmt_xxx",
  "message": "评论已添加"
}
```

**评论数据结构**:
```json
{
  "id": "cmt_xxx",
  "content": "评论内容",
  "user_id": "用户ID",
  "reply_to": "被回复的评论ID" (可选),
  "created_at": 1640995200,  // 发布时间
  "updated_at": 1640995200   // 最后编辑时间
}
```

### 7. 更新评论
**POST** `/articles/{article_id}/comment/{comment_id}/update`

更新指定评论，自动更新编辑时间。

### 8. 删除评论
**GET** `/articles/{article_id}/comment/{comment_id}/delete`

删除指定评论。

## 通知管理API
### 1. 获取用户通知列表
**GET** `/notifications/{user_id}`

获取指定用户的通知列表。

**路径参数**:
- `user_id`: 用户唯一标识符

**查询参数**:
- `limit` (可选, int): 每页通知数量，默认20
- `offset` (可选, int): 偏移量，默认0

**成功响应**:
```json
[
  {
    "id": "note_xxx",
    "message": "通知内容",
    "type": "通知类型",
    "created_at": 1640995200,
    "read": false
  }
]
```

### 2. 获取通知详情
**GET** `/notifications/{user_id}/{notification_id}`

获取指定通知的详细信息。

**路径参数**:
- `user_id`: 用户唯一标识符
- `notification_id`: 通知唯一标识符

**成功响应**:
返回通知详细信息对象

**错误响应**:
- 404: 通知不存在

### 3. 更新通知状态
**GET** `/notifications/{user_id}/{notification_id}/{status}`

标记通知为已读或未读。

**路径参数**:
- `user_id`: 用户唯一标识符
- `notification_id`: 通知唯一标识符
- `status`: 状态，"readed"或"unreaded"

**成功响应**:
```json
{
  "message": "通知状态已更新为 readed"
}
```

**错误响应**:
- 400: 无效的状态值
- 404: 通知不存在

### 4. 添加通知
**POST** `/notifications/{user_id}/add`

为指定用户添加新通知。

**路径参数**:
- `user_id`: 用户唯一标识符

**请求体**:
```json
{
  "message": "通知内容",
  "type": "通知类型" (可选，默认"info")
}
```

**成功响应** (201 Created):
```json
{
  "id": "note_xxx",
  "message": "通知已添加"
}
```

**错误响应**:
- 400: 缺少必要字段(message)

### 5. 删除通知
**GET** `/notifications/{user_id}/{notification_id}/delete`

删除指定通知。

**路径参数**:
- `user_id`: 用户唯一标识符
- `notification_id`: 通知唯一标识符

**成功响应**:
```json
{
  "message": "通知已删除"
}

## 错误处理
（保持不变，详见原API文档）

## 新增功能说明

### 1. 评论增强功能
- **回复功能**: 通过`reply_to`字段支持评论回复，值为被回复评论的ID
- **时间记录**: 每条评论都记录`created_at`(发布时间)和`updated_at`(最后编辑时间)

### 2. 文章分类功能
- **分类字段**: 每篇文章都有`category`字段，支持自定义分类（如"club"、"activity"、"system"等）
- **分类筛选**: 在获取文章列表时可通过`category`参数筛选特定分类的文章

### 3. 文章扩展筛选
- **clubid**: 支持记录和筛选俱乐部ID，便于按俱乐部组织内容
- **acid**: 支持记录和筛选活动ID，便于按活动组织内容
- **组合筛选**: 可同时使用分类、clubid、acid进行多维度筛选

这些更新使系统更加灵活，能够支持更复杂的内容组织和筛选需求，同时保持了原有的API兼容性。