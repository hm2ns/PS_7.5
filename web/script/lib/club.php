<?php
$remoteBase = "http://127.0.0.1:8118";
function GET($uri, $args = [])
{
    global $remoteBase;
    return remote::get("$remoteBase/$uri", $args);
}
function POST($uri, $args = [])
{
    global $remoteBase;
    return remote::post($remoteBase . "/$uri", $args);
}
function queryStuCahe($uid)
{
    if (empty($uid)) return [];
    return GET("student/$uid");
}
function GlobalSearch($keyword, $type = "all")
{
    return GET("search", ["q" => $keyword, "type" => $type]);
}
function GlobalStats($type = "")
{
    if ($type != "") {
        $type = "/$type";
    }
    $data = GET("stats$type");
    return $data['status'] == "success" ? $data['data'] : [];
}
function saveData()
{
    return GET("save");
}
function BaseStatus()
{
    return GET("status");
}
class club
{
    public static function getInfo($id, $simple = 0, $adv = 0)
    {
        $data = GET("club/$id" . ($adv == 1 ? "/adv" : ""));
        if ($data['status'] != "success") {
            return false;
        }
        $data = $data['data'];
        if ($simple == 1) {
            $data2 = [
                "clubid" => $data["clubid"],
                "name" => $data["name"],
                "description" => $data["description"],
                "logo" => $data["logo"],
                "status" => $data["status"],
                "createtime" => $data["createtime"],
                "admins" => $data["admins"],
                "members" => count($data["members"]),
                "minister" => $data["minister"],
                "update_time" => $data["update_time"],
                "creator" => $data["creator"],
            ];
        } else {
            $data2 = $data;
        }
        return $data2;
    }
    public static function setInfo($id, $info)
    {
        $info['members'] = array_values($info['members']);
        $info['admins'] = array_values($info['admins']);
        $info['minister'] = array_values($info['minister']);
        $res = POST("club/$id/update", $info);
        if ($res['status'] != "success") {
            ERLOG("An error occured while updating club info.$id," . $res['message']);
        }
        return $res['status'] == "success" ? $res['data'] : false;
    }
    public static function getActivities($clubid)
    {
        $data = GET("club/$clubid/activities");
        return $data['status'] == "success" ? $data['data'] : [];
    }
    public static function new($cfg)
    {
        $res = POST("club", $cfg);
        if ($res['status'] == "success") {
            return $res['data'];
        }
        view::alert($res['message'], "danger");
        return false;
    }
    public static function empcfg()
    {
        return [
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
            "minister" => []
        ];
    }
    public static function statusHTML($status)
    {
        switch ($status) {
            case 0:
                return '<span class="badge bg-warning">未入驻</span>';
            case 1:
                return '<span class="badge bg-primary">已入驻</span>';
            case 2:
                return '<span class="badge bg-primary">积极活动</span>';
            case 3:
                return '<span class="badge bg-success">积极活动※</span>';
            case 4:
                return '<span class="badge bg-success">积极活动※※</span>';
            case -1:
                return '<span class="badge bg-danger">被禁止活动</span>';
            default:
                return '<span class="badge bg-secondary">已删除</span>';
        }
    }

    public static function roleHTML($roleLevel)
    {
        switch ($roleLevel) {
            case 1:
                return '<span class="badge bg-info">普通成员</span>';
            case 3:
                return '<span class="badge bg-warning">部长/副部长</span>';
            case 8:
                return '<span class="badge bg-warning">社长/副社长</span>';
            case 9:
                return '<span class="badge bg-danger">社长/副社长</span>';
            default:
                return '<span class="badge bg-secondary">未知角色</span>';
        }
    }

    public static function viewsHTML($views)
    {
        if ($views > 10000) {
            return view::icon("fire") . " " . round($views / 10000, 2) . 'W';
        }
        if ($views > 1000) {
            return view::icon("fire") . " " . round($views / 1000, 2) . 'K';
        }
        return view::icon("fire") . " " . $views;
    }

    public static function RatingHTML($rating)
    {
        if (!$rating) $rating  = 0;
        if ($rating > 1000) {
            return view::icon("award-fill") . " " . round($rating / 1000, 2) . 'K';
        }
        return view::icon("award") . " " . $rating;
    }

    public static function filter($name = "", $tags = "", $status = "", $min_members = 0, $max_members = null)
    {
        return GET("clubs/filter", ["name" => $name, "tags" => $tags, "status" => $status, "min_members" => $min_members, "max_members" => $max_members]);
    }

    public static function ManageAbleClubs($type, $uid = "")
    {
        if (empty($uid) || $uid == user::read()['name']) {
            $uid = user::read()['name'];
            $isSuperuser = user::is_superuser();
        } else {
            $isSuperuser = user::is_superuserO($uid);
        }
        if (!$isSuperuser) {
            $studentInfo = GET("student/$uid");
            if ($studentInfo['status'] === 'success' && !empty($studentInfo['data']['clubs'])) {
                foreach ($studentInfo['data']['clubs'] as $clubid => $info) {
                    if ($info['role'] === 'admin') {
                        $hasManageableClub = true;
                        $userClubIds[] = $clubid;
                    }
                }
            }
            return $hasManageableClub ? $userClubIds : [];
        }
        $data = GET("clubs/filter");
        if($data['status'] != "success"){
            ERLOG("An error occured while fetching club list.FUNCTION club::ManageAbleClubs");
            return [];
        }
        foreach ($data['data'] as $info) {
            $ans[]=$info['clubid'];
        }
        return $ans;
    }
}

class activity
{
    public static function getInfo($id)
    {
        $data = GET("activity/$id");
        if ($data['status'] != "success") {
            return false;
        }
        $data = $data['data'];
        return $data;
    }
    public static function setInfo($id, $info)
    {
        $res = POST("activity/$id/update", $info);
        return $res['status'] == "success" ? $res['data'] : false;
    }
    public static function new($cfg)
    {
        $res = POST("activity", $cfg);
        if ($res['status'] == "success") {
            return $res['data'];
        }
        view::alert($res['message'], "danger");
        return false;
    }
    public static function empcfg()
    {
        return [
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
            "comments" => []
        ];
    }
    public static function statusHTML($data)
    {
        $status = $data['status'];
        switch ($status) {
            case 0:
                return '<span class="badge bg-warning">未发布</span>';
            case 1:
                $ans="";
                //判断未开始、结束、进行中
                if($data['acttime']>time()){
                    $ans.='<span class="badge bg-warning">未开始</span>';
                }elseif($data['endtime']<time()){
                    $ans.='<span class="badge bg-danger">已结束</span>';
                }else{
                    $ans.='<span class="badge bg-success">进行中</span>';
                }
                if($data['type']==1){
                    $ans.='<span class="ms-1 badge bg-purple">官方活动</span>';
                }
                return $ans;
            case -1:
                return '<span class="badge bg-danger">被禁止活动</span>';
            default:
                return '<span class="badge bg-secondary">已删除</span>';
        }
    }

    public static function locationHTML($data)
    {
        $location = $data['location'];
        switch ($location) {
            case 0:
                return view::icon("geo-alt").'<span class="ps-1">校内</span>';
            case 1:
                return view::icon("geo-alt").'<span class="ps-1">校外</span>';
            case 2:
                return view::icon("geo-alt").'<span class="ps-1">仅线上</span>';
            default:
        }
    }

    public static function filter($name = "", $tags = "", $status = "", $type = "", $location = "", $starttime = null, $endtime = null)
    {
        return GET("activities/filter", ["name" => $name, "tags" => $tags, "status" => $status, "type" => $type, "location" => $location, "starttime" => $starttime, "endtime" => $endtime]);
    }
}

class clubMixedData
{
    public static function createBase($cid)
    {
        return DB::createbase($cid, "", "clubs");
    }
    public static function get($cid, $dataid)
    {
        return DB::getData($cid . "/" . $dataid, "clubs");
    }
    public static function set($cid, $dataid, $data)
    {
        //首先判定数据库是否存在
        if (!DB::exi($cid . "/", "clubs")) {
            self::createBase($cid);
        }
        return DB::putdata($cid . "/" . $dataid, $data, "clubs");
    }

    public static function getSecpart($clubid)
    {
        return self::get($clubid, "secpart") ?: [
            "title" => "未定义项目",
            "content" => "未定义内容"
        ];
    }

    public static function setSecpart($clubid, $data)
    {
        return self::set($clubid, "secpart", $data);
    }

    public static function getCodes($clubid)
    {
        return self::get($clubid, "codes") ?: [
            "content" => "未定义内容",
            "creator" => "",
            "time" => 0,
            "history" => []
        ];
    }
    public static function setCodes($clubid, $data)
    {
        return self::set($clubid, "codes", $data);
    }
    public static function getCourse($clubid)
    {
        return self::get($clubid, "course") ?: [
            "content" => "未定义内容",
            "creator" => "",
            "time" => 0,
            "history" => []
        ];
    }

    public static function setCourse($clubid, $data)
    {
        return self::set($clubid, "course", $data);
    }

    public static function getAuth($clubid)
    {
        return self::get($clubid, "auth") ?: [
            "basic" => 8,
            "auth" => 8,
            "code" => 8,
            "course" => 8,
            "activity" => 8,
            "article" => 8,
            "application_admin" => 8
        ];
    }
    public static function setAuth($clubid, $data)
    {
        return self::set($clubid, "auth", $data);
    }

    public static function AuthCheck($clubid, $authtype, $userid): bool
    {
        $auth = clubMixedData::getAuth($clubid);
        $cache = queryStuCahe($userid)['data']['clubs'] ?: [];
        foreach ($cache as $c) {
            $cid = $c['clubid'];
            if ($cid == $clubid) {
                if ($auth[$authtype] <= $c['level']) {
                    return true;
                }
            }
        }
        return false;
    }
}
