<?php
/*
{
"endpoints": [
    "/club/\u003Cclubid\u003E/apply - POST 提交申请",
    "/club/\u003Cclubid\u003E/applications - GET 获取申请列表",
    "/club/\u003Cclubid\u003E/applications/\u003Cstuid\u003E/review - POST 审核申请",
    "/student/\u003Cstuid\u003E/applications - GET 学生申请记录",
]
}
*/
class application_Py
{
    static public function get_Club($clubID)
    {
        return GET("club/$clubID/applications");
    }
    static public function get_Stu($stuID)
    {
        return GET("student/$stuID/applications");
    }
    /**
     * 提交申请
     * {
     *   "stuid": "2020001",
     *   "name": "张三",
     *   "profile": "我热爱编程，希望加入社团学习..."
     * }
     * @param string $clubID 社团ID
     * @param array $args 参数
     * @return array
     */
    static public function new($clubID, $args)
    {
        return POST("club/$clubID/apply", $args);
    }
    /**
     * 审核申请
     * {
     *   "status": 1,  // 1=通过，2=拒绝
     *   "reviewer": "李老师",
     *   "note": "欢迎加入！"
     * }
     * @param string $clubID 社团ID
     * @param string $stuID 学生ID
     * @param array $args 参数
     * @return array
     */
    static public function review($clubID, $stuID, $args)
    {
        return POST("club/$clubID/applications/$stuID/review", $args);
    }
    /**
     * 删除申请
     * @param string $clubID 社团ID
     * @param string $stuID 学生ID
     * @return array
     */
    static public function del_Stu($clubID, $stuID)
    {
        return GET("club/$clubID/applications/$stuID");
    }
    static public function statusHTML($status)
    {
        switch ($status) {
            case 0:
                return '<span class="badge bg-warning">待审核</span>';
            case 1:
                return '<span class="badge bg-success">通过</span>';
            case 2:
                return '<span class="badge bg-danger">拒绝</span>';
            default:
                return '<span class="badge bg-secondary">未知</span>';
        }
    }

    static public function ClubJoinable($clubIDorCfg, $applys = [])
    {
        if (is_string($clubIDorCfg)) {
            $clubCfg = club::getInfo($clubIDorCfg);
            $clubID = $clubCfg['clubid'];
        } elseif (is_array($clubIDorCfg)) {
            $clubCfg = $clubIDorCfg;
            $clubID = $clubCfg['clubid'];
        }
        if (empty($applys)) {
            $applys = self::get_Club($clubID)['data'];
        }
        $allMembers = $clubCfg['members'];
        foreach ($applys as $apply) {
            if ($apply['status'] == 2) continue; // 拒绝的不计入总人数
            $allMembers[] = $apply['stuid'];
        }
        //去重
        $allMembers = array_unique($allMembers);
        return count($allMembers) < $GLOBALS['MAX_CLUB_MEMEBERS'];
    }

    /**
     * 学生是否可加入社团
     * @param string $stuID 学生ID
     * @param array $myclubs 学生已加入的社团
     * @param array $myapplys 学生的申请记录
     * @return bool|int 0=可加入，1=已加入社团 2=已申请社团 3=申请次数超过5次 4=已申请此社团

     */
    static public function StuJoinable($stuID, $clubid, $myclubs = "NULL", $myapplys = "NULL")
    {
        if (!is_array($myclubs)) {
            $myclubs = queryStuCahe($stuID)['data']['clubs'];
        }
        if (!is_array($myapplys)) {
            $myapplys = self::get_Stu($stuID)['data'];
        }
        if (!empty($myclubs)) {
            return 1;
        }
        if (!empty($myapplys)) {
            foreach ($myapplys as $tcid => $apply) {
                if ($tcid == $clubid) {
                    return 4;
                }
                if ($apply['status'] != 2) {
                    return 2;
                }
            }
        }
        if (count($myapplys) >= 3) {
            return 3;
        }
        return 0;
    }
}

class application
{
    /**
     * 根据申请ID获取申请详情
     */
    public static function get($id)
    {
        $data = DB::getData("datas/$id", "joinment");
        if ($data['unlink'] == 1) {
            return false;
        }
        return $data;
    }

    /**
     * 保存或更新申请详情
     */
    public static function set($id, $data)
    {
        return DB::putData("datas/$id", $data, "joinment");
    }

    /**
     * 逻辑删除申请（标记为 unlink）
     */
    public static function del($id)
    {
        $data = self::get($id);
        if ($data === false) {
            return false;
        }
        $data['unlink'] = 1;
        return self::set($id, $data);
    }

    /**
     * 获取社团的申请索引 (stuid => apply_id 映射)
     */
    public static function GetClubIndex($clubid)
    {
        $index = DB::getData("club/$clubid", "joinment");
        return is_array($index) ? $index : [];
    }

    /**
     * 保存社团的申请索引
     */
    public static function SetClubIndex($clubid, $data)
    {
        return DB::putData("club/$clubid", $data, "joinment");
    }

    /**
     * 获取学生的申请索引 (clubid => apply_id 映射)
     */
    public static function GetStuIndex($stuid)
    {
        $index = DB::getData("student/$stuid", "joinment");
        return is_array($index) ? $index : [];
    }

    /**
     * 保存学生的申请索引
     */
    public static function SetStuIndex($stuid, $data)
    {
        return DB::putData("student/$stuid", $data, "joinment");
    }

    /**
     * 生成唯一的申请ID
     */
    private static function generateApplyID($clubid, $stuid)
    {
        return md5($clubid . '_' . $stuid . '_' . time());
    }

    /**
     * 实现 application::new()
     * 提交一个新的申请
     */
    public static function new($clubID, $args)
    {
        $stuid = $args['stuid'];
        $applyID = self::generateApplyID($clubID, $stuid);

        // 1. 创建申请详情
        $applyData = [
            'applyid' => $applyID,
            'clubid' => $clubID,
            'stuid' => $stuid,
            'name' => $args['name'] ?: student::getNameById($stuid),
            'profile' => $args['profile'],
            'status' => $args['status'] ?: 0, // 待审核
            'reviewer' => $args['reviewer'] ?: "",
            'note' => $args['note'] ?: 0,
            'apply_time' => intval($args['apply_time']?:time()),
            'review_time' => intval($args['review_time']?:time()),
            'unlink' => 0
        ];
        self::set($applyID, $applyData);

        // 2. 更新社团索引
        $clubIndex = self::GetClubIndex($clubID);
        $clubIndex[$stuid] = $applyID;
        self::SetClubIndex($clubID, $clubIndex);

        // 3. 更新学生索引
        $stuIndex = self::GetStuIndex($stuid);
        $stuIndex[$clubID] = $applyID;
        self::SetStuIndex($stuid, $stuIndex);

        return ['code' => 200, 'message' => '申请提交成功', 'data' => $applyData,"status"=>"success"];
    }

    /**
     * 实现 application::get_Club()
     * 获取某个社团的所有申请列表
     */
    public static function get_Club($clubID)
    {
        $clubIndex = self::GetClubIndex($clubID);
        $applications = [];

        foreach ($clubIndex as $stuid => $applyID) {
            $applyData = self::get($applyID);
            if ($applyData !== false) {
                // 将 stuid 作为 key，与原始 API 保持一致
                $applications[$stuid] = $applyData;
            }
        }

        return ['code' => 200, 'message' => '获取成功', 'data' => $applications];
    }

    /**
     * 实现 application::get_Stu()
     * 获取某个学生的所有申请记录
     */
    public static function get_Stu($stuID)
    {
        $stuIndex = self::GetStuIndex($stuID);
        $applications = [];

        foreach ($stuIndex as $clubid => $applyID) {
            $applyData = self::get($applyID);
            if ($applyData !== false) {
                // 将 clubid 作为 key，与原始 API 保持一致
                $applications[$clubid] = $applyData;
            }
        }

        return ['code' => 200, 'message' => '获取成功', 'data' => $applications];
    }

    /**
     * 实现 application::review()
     * 审核一个申请
     */
    public static function review($clubID, $stuID, $args)
    {
        $clubIndex = self::GetClubIndex($clubID);
        if (!isset($clubIndex[$stuID])) {
            return ['code' => 404, 'message' => '申请记录不存在', 'data' => null,"status"=>"danger"];
        }

        $applyID = $clubIndex[$stuID];
        $applyData = self::get($applyID);
        if ($applyData === false) {
            return ['code' => 404, 'message' => '申请记录不存在', 'data' => null,"status"=>"danger"];
        }

        // 更新申请状态
        $applyData['status'] = $args['status'];
        $applyData['reviewer'] = $args['reviewer'] ?? '';
        $applyData['review_note'] = $args['note'] ?? '';
        $applyData['review_time'] = time();
        self::set($applyID, $applyData);

        // 如果审核通过，需要将学生加入社团成员列表
        /*if ($args['status'] == 1) {
            $clubCfg = club::getInfo($clubID);
            $clubCfg['members'][] = $stuID;
            // 去重
            $clubCfg['members'] = array_unique($clubCfg['members']);
            club::setInfo($clubID, $clubCfg);
        }*/

        return ['code' => 200, 'message' => '审核成功', 'data' => $applyData,"status"=>"success"];
    }

    /**
     * 实现 application::del_Stu()
     * 删除（逻辑删除）一个申请
     * 注意：此操作通常由学生自己发起，用于撤回申请
     */
    public static function del_Stu($clubID, $stuID)
    {
        $clubIndex = self::GetClubIndex($clubID);
        $stuIndex = self::GetStuIndex($stuID);

        if (!isset($clubIndex[$stuID]) || !isset($stuIndex[$clubID])) {
            return ['code' => 404, 'message' => '申请记录不存在', 'data' => null,"status"=>"danger"];
        }

        $applyID = $clubIndex[$stuID];

        // 1. 逻辑删除申请详情
        self::del($applyID);

        // 2. 从社团索引中移除
        unset($clubIndex[$stuID]);
        self::SetClubIndex($clubID, $clubIndex);

        // 3. 从学生索引中移除
        unset($stuIndex[$clubID]);
        self::SetStuIndex($stuID, $stuIndex);

        return ['code' => 200, 'message' => '申请已撤回', 'data' => null,"status"=>"success"];
    }
    static public function statusHTML($status)
    {
        switch ($status) {
            case 0:
                return '<span class="badge bg-warning">待审核</span>';
            case 1:
                return '<span class="badge bg-success">通过</span>';
            case 2:
                return '<span class="badge bg-danger">拒绝</span>';
            default:
                return '<span class="badge bg-secondary">未知</span>';
        }
    }

    static public function ClubJoinable($clubIDorCfg, $applys = [])
    {
        if (is_string($clubIDorCfg)) {
            $clubCfg = club::getInfo($clubIDorCfg);
            $clubID = $clubCfg['clubid'];
        } elseif (is_array($clubIDorCfg)) {
            $clubCfg = $clubIDorCfg;
            $clubID = $clubCfg['clubid'];
        }
        if (empty($applys)) {
            $applys = self::get_Club($clubID)['data'];
        }
        $allMembers = $clubCfg['members'];
        foreach ($applys as $apply) {
            if ($apply['status'] == 2) continue; // 拒绝的不计入总人数
            $allMembers[] = $apply['stuid'];
        }
        //去重
        $allMembers = array_unique($allMembers);
        return count($allMembers) < $GLOBALS['MAX_CLUB_MEMEBERS'];
    }

    /**
     * 学生是否可加入社团
     * @param string $stuID 学生ID
     * @param array $myclubs 学生已加入的社团
     * @param array $myapplys 学生的申请记录
     * @return bool|int 0=可加入，1=已加入社团 2=已申请社团 3=申请次数超过5次 4=已申请此社团 5=报名已截止

     */
    static public function StuJoinable($stuID, $clubid, $myclubs = "NULL", $myapplys = "NULL")
    {
        if($GLOBALS['STOPJOINCLUB']){
            return 5;
        }
        if (!is_array($myclubs)) {
            $myclubs = queryStuCahe($stuID)['data']['clubs'];
        }
        if (!is_array($myapplys)) {
            $myapplys = self::get_Stu($stuID)['data'];
        }
        if (!empty($myclubs)) {
            return 1;
        }
        if (!empty($myapplys)) {
            foreach ($myapplys as $tcid => $apply) {
                if ($tcid == $clubid) {
                    return 4;
                }
                if ($apply['status'] != 2) {
                    return 2;
                }
            }
        }
        if (count($myapplys) >= 3) {
            return 3;
        }
        return 0;
    }
}
