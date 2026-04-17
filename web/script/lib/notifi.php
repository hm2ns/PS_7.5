<?php
 
class notification
{
    /**
     * 获取用户通知列表
     * GET /notifications
     *
     * 获取指定用户的全部通知或按条件筛选的通知
     *
     * 查询参数:
     * - `uid` (必需, string): 用户ID
     *
     * @return array 通知列表
     */
    public static function getNotifications($uid)
    {
        $uid=urlencode($uid);
        return SQSGET("notifications/$uid");
    }
    
    /**
     * 获取单个通知详情
     * GET /notifications/{uid}/{notification_id}
     *
     * 获取指定通知的详细信息
     *
     * @param string $notification_id 通知ID
     * @return array 通知详情
     */
    public static function getNotification($uid,$notification_id)
    {
        return SQSGET("notifications/$uid/$notification_id");
    }
    
    public static function UnZIPMes($data){
        $subdata=json_decode($data['message'],true);
        return array_merge($subdata,$data);
    }

    /**
     * 创建新通知
     * POST /notifications
     *
     * 创建一条新通知
     * 
     * "user_id": "接收用户ID",
     * 请求体:
     * {
     * "message": "通知内容",
     * "type": "通知类型" (可选，默认"info")
     * }
     *
     * @param array $args 通知数据
     * @return array 创建结果
     */
    public static function createNotification($uid,$args)
    {
        return SQSPOST("notifications/$uid/add", $args);
    }
    
    /**
     * 更新通知状态（标记为已读）
     * POST /notifications/{notification_id}/read
     *
     * 将指定通知标记为已读
     *
     *
     * @param string $notification_id 通知ID
     * @return array 更新结果
     */
    public static function markAsRead($uid,$notification_id)
    {
        return SQSPOST("notifications/$uid/$notification_id/read", []);
    }
    
    /**
     * 删除单个通知
     * GET /notifications/{notification_id}/delete
     *
     * 删除指定通知
     *
     *
     * @param string $notification_id 通知ID
     * @return array 删除结果
     */
    public static function deleteNotification($uid,$notification_id)
    {
        return SQSGET("notifications/$uid/$notification_id/delete");
    }

}