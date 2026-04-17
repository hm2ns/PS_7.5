<?php
$SQS_URI = "http://127.0.0.1:8117/";

function SQSGET($uri, $args = [])
{
    global $SQS_URI;
    return remote::get("$SQS_URI/$uri", $args);
}

function SQSPOST($uri, $args = [])
{
    global $SQS_URI;
    return remote::post($SQS_URI . "/$uri", $args);
}

class article
{
    public static $types=[
        "wall"=>"校园墙",
        "club"=>"社团",
        "activity"=>"活动",
        "system"=>"通知公告",
        "general"=>"普通",
        "other"=>"其他",
    ];
    /**
     * 获取广场文章列表，支持分页、排序和多种筛选条件。
     *
     * 查询参数:
     * - `limit` (可选, int): 每页文章数量，默认10
     * - `offset` (可选, int): 偏移量，默认0
     * - `sort` (可选, string): 排序方式，"newest"(默认)或"oldest"
     * - `category` (可选, string): 文章分类筛选（如"club"、"activity"、"system"等）
     * - `clubid` (可选, string): 俱乐部ID筛选
     * - `acid` (可选, string): 活动ID筛选
     * @return array
     */
    public static function articles($args = [])
    {
        foreach ($args as $key => $value) {
            if ($value === null) {
                unset($args[$key]);
            }
        }
        return SQSGET("articles", $args);
    }

    /**
     * 获取文章详情
     * GET /articles/{article_id}
     *
     * 获取指定文章的详细信息。
     *
     * 路径参数:
     * - `article_id`: 文章唯一标识符
     *
     * 成功响应:
     * 返回文章详细信息对象
     */
    public static function getarticle($article_id)
    {
        return SQSGET("articles/$article_id");
    }

    public static function extendContent($data){
        if(is_array($data['content'])){
            return $data;
        }
        $nc = json_decode($data['content']);
        if(!$nc){
            $nc=[
                "text"=>$data['content'],
                "cover"=>$GLOBALS['DEFAULT_COVER'],
                "imgs"=>[]
            ];
        }
        $data['content']=[
            "text"=>$nc['text'],
            "cover"=>$nc['cover'],
            "imgs"=>$nc['imgs']
        ];
        return $data;
    }
    public static function dextendContent($data){
        if(!is_array($data['content'])){
            return $data;
        }
        $data['content']=json_encode($data['content']);
        return $data;
    }

    public static function typeEtC($e){
        return self::$types[$e]?:"未分组";
    }

    /**
     * POST /newarticle
     *
     * 创建一篇新文章，支持指定分类、clubid和acid。
     *
     * 请求体:
     * {
     *   "title": "文章标题",
     *   "content": "文章内容",
     *   "author_id": "作者ID" (可选，默认"anonymous"),
     *   "category": "文章分类" (可选，默认"general"),
     *   "clubid": "俱乐部ID" (可选),
     *   "acid": "活动ID" (可选)
     * }
     *
     * 成功响应 (201 Created):
     * {
     *   "id": "art_xxx",
     *   "message": "文章创建成功"
     * }
     */
    public static function newarticle($args)
    {
        return SQSPOST("newarticle", $args);
    }

    /**
     * 更新文章
     * POST /articles/{article_id}/update
     *
     * 更新指定文章的内容和属性。
     *
     * 路径参数:
     * - `article_id`: 文章唯一标识符
     *
     * 请求体:
     * {
     *   "title": "新标题" (可选),
     *   "content": "新内容" (可选),
     *   "category": "新分类" (可选),
     *   "clubid": "新俱乐部ID" (可选),
     *   "acid": "新活动ID" (可选)
     * }
     */
    public static function updatearticle($article_id, $args)
    {
        return SQSPOST("articles/$article_id/update", $args);
    }

    /**
     * 删除文章
     * GET /articles/{article_id}/delete
     *
     * 删除指定文章。
     */
    public static function deletearticle($article_id)
    {
        return SQSGET("articles/$article_id/delete");
    }

    /**
     * 添加评论
     * POST /articles/{article_id}/comment
     *
     * 为指定文章添加评论，支持回复其他评论。
     *
     * 路径参数:
     * - `article_id`: 文章唯一标识符
     *
     * 请求体:
     * {
     *   "content": "评论内容",
     *   "user_id": "用户ID" (可选，默认"anonymous"),
     *   "reply_to": "被回复的评论ID" (可选)
     * }
     *
     * 成功响应 (201 Created):
     * {
     *   "id": "cmt_xxx",
     *   "message": "评论已添加"
     * }
     */
    public static function addComment($article_id, $args)
    {
        return SQSPOST("articles/$article_id/comment", $args);
    }

    /**
     * 更新评论
     * POST /articles/{article_id}/comment/{comment_id}/update
     *
     * 更新指定评论，自动更新编辑时间。
     *
     * 路径参数:
     * - `article_id`: 文章唯一标识符
     * - `comment_id`: 评论唯一标识符
     *
     * 请求体:
     * {
     *   "content": "更新后的评论内容"
     * }
     */
    public static function updateComment($article_id, $comment_id, $args)
    {
        return SQSPOST("articles/$article_id/comment/$comment_id/update", $args);
    }

    /**
     * 删除评论
     * GET /articles/{article_id}/comment/{comment_id}/delete
     *
     * 删除指定评论。
     *
     * 路径参数:
     * - `article_id`: 文章唯一标识符
     * - `comment_id`: 评论唯一标识符
     */
    public static function deleteComment($article_id, $comment_id)
    {
        return SQSGET("articles/$article_id/comment/$comment_id/delete");
    }
}
