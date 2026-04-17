<?php
/// User 改进版 适用于通过学号等登录
// 加入学生与老师并行 
// 管理员等级修改为>=3
$GLOBALS['username'] = strtolower(preg_replace('/[\/\\\:\*\?\"<>\|]/', '', $_COOKIE['ps_login_name']));
$GLOBALS['userprofile'] = array();
$emptycfg = array(
    'nick' => '',
    'password' => 'X',
    'llt' => time(),
    'power' => 1,
    'about' => '',
    "ban" => 1,
    "email" => "",
    "grade" => "",
    "class" => "",
    "name" => "",
    "xh" => "",
    "zone" => [],
    "loginhistory" => []
);
class user
{
    /**
     * 获取（已登录）用户的信息
     * @return array('name'=>"<USERID>","profile"=>"<USERPROFILE>")
     */
    public static function read()
    {
        return array(
            "name" => strtolower($GLOBALS['username']),
            "profile" => $GLOBALS['userprofile'],
            "xh" => $GLOBALS['userprofile']['xh'],
            "bname" => $GLOBALS['userprofile']['name'],
            "class" => $GLOBALS['userprofile']['class'],
            "power" => $GLOBALS['userprofile']['power'],
            "grade" => $GLOBALS['userprofile']['grade'],
        );
    }
    /**
     * 查询用户信息
     * @input username=><USERID>
     * @return userprofile
     */
    public static function queryUser($username)
    {
        $uprofile = DB::getdata("user/$username", "main");
        if (empty($uprofile) || $uprofile['unlink'] === 1 || $uprofile['ban'] === 1) {
            return 0;
        }
        return $uprofile;
    }
    /**
     * 查询用户昵称
     * @input username=><USERID>,html=><是否需要使用HTML格式展示>，link=><是否需要使用链接格式展示>
     * @return string=>用户昵称
     */
    public static function queryUserNickNoCache($username, $html = 0, $link = 0)
    {
        if (empty($username) || $username == "anonymous" || $username == "system") {
            return "匿名用户";
        }
        if ($username === self::read()['name']) {
            $uprofile = self::read()['profile'];
        } else {
            $uprofile = DB::getdata("user/$username", "main");
            if (empty($uprofile) || $uprofile['unlink'] === 1 || $uprofile['ban'] === 1) {
                return "未知用户";
            }
        }
        if ($html == 1) {
            if ($uprofile['style'] == 'bili') {
                $uprofile['username'] = $uprofile['username'] ?: $username;
                return self::biliNick($uprofile, $link);
            }
            $color = user::NickColor($uprofile);
            $namespan = "<span class='text-" . $color . "'>" . htmlspecialchars($uprofile['nick']) . "</span>";
            if ($uprofile['tag']) {
                $namespan .=  "<span class='mx-1 badge badge-sm p-1 rounded-1 bg-$color text-light'>" . htmlspecialchars($uprofile['tag']) . "</span>";
            }
            $namespan .= self::toggle($uprofile);
            if ($link == 1) {
                return "<a target='_blank' style='font-weight:bold' href='/visituser?uid=$username'>" . "$namespan</a>";
            }
            return  $namespan;
        }
        return htmlspecialchars($uprofile['nick']);
    }

    public static function queryUserNick($username, $html = 0, $link = 0)
    {
        if ($GLOBALS['usernamecache'][$username][$html][$link] !== null) {
            return $GLOBALS['usernamecache'][$username][$html][$link];
        } else {
            $GLOBALS['usernamecache'][$username][$html][$link] = user::queryUserNickNoCache($username, $html, $link);
            return $GLOBALS['usernamecache'][$username][$html][$link];
        }
    }
    /**
     * 获取用户昵称的颜色，对应Bootstrap组件颜色，输入值为用户配置文件
     * 一般不单独使用
     */
    public static function NickColor($user)
    {
        /*
        Admin:purple 紫色
        User:primary 深蓝
        Rating>100 success 浅绿
        Rating>150 orange 橙色
        Rating>200 danger 红色
        Baned brown 棕色
        VIP/leader/doctor magenta 粉色
        */
        if ($user['ban'] == 1) {
            return "brown";
        }
        if ($user['power'] >= 3) {
            return "purple";
        }
        if ($user['power'] >= 2 || $user['vip'] == 1) {
            return "magenta";
        }
        if ($user['rating'] >= 200) {
            return "danger";
        }
        if ($user['rating'] >= 150) {
            return "orange";
        }
        if ($user['rating'] >= 100) {
            return "success";
        }
        return "primary";
    }
    public static function biliNick($uprofile, $link)
    {
        $ans = "";
        $color = "";
        $addtion = view::biliIcon("LV".self::bililv($uprofile));
        if ($uprofile['vip']) {
            $color = "magenta";
            $addtion .= view::biliIcon("big-vip");
        } else {
            $color = "dark";
        }
        if ($uprofile['confirm'] == "personal") {
            $addtion .= view::biliIcon("personal");
        }
        else if($uprofile['confirm'] == "business"){
            $addtion .= view::biliIcon("business");
        }
        
        $ans .= "<span class='text-$color'>" . htmlspecialchars($uprofile['nick']) . "$addtion</span>";
        if ($link == 1) {
            $ans = "<a href='/visituser?uid=$uprofile[username]'>$ans</a>";
        }
        return $ans;
    }
    /**
     * 获取用户等级
     * @param array $uprofile 用户资料数组，需包含 'rating' 字段，可选 'is_banned'
     * @return string 用户等级
     * 6_Lightning: 200以上（rating >= 200）
     * 6: 150-200（150 <= rating < 200）
     * 5: 110-150（110 <= rating < 150）
     * 4: 80-110（80 <= rating < 110）
     * 3: 40-80（40 <= rating < 80）
     * 2: 10-40（10 <= rating < 40）
     * 1: 0-10（0 <= rating < 10）
     * 0: rating < 0 或用户被封禁（ban）
     */
    public static function bililv($uprofile)
    {
        // 检查是否被封禁
        if (isset($uprofile['ban']) && $uprofile['ban']) {
            return "0";
        }

        $rating = $uprofile['rating'] ?? 0; // 防止未定义

        if ($rating >= 200) {
            return "6_Lightning";
        } elseif ($rating >= 150) {
            return "6";
        } elseif ($rating >= 110) {
            return "5";
        } elseif ($rating >= 80) {
            return "4";
        } elseif ($rating >= 40) {
            return "3";
        } elseif ($rating >= 10) {
            return "2";
        } elseif ($rating >= 0) {
            return "1";
        } else {
            return "0"; // rating < 0
        }
    }

    public static function toggle($user)
    {
        if (is_array($user)) $toggle = $user['toggle'] ?: 0;
        else $toggle = $user ?: 0;
        $icon = view::icon("patch-check-fill");
        switch ($toggle) {
            case 0:
                return "";
            case 1:
                return "<span class='text-success'>$icon</span>";
            case 2:
                return "<span class='text-primary'>$icon</span>";
            case 3:
                return "<span class='text-warning'>$icon</span>";
        }
    }
    /**
     * 强制获取用户信息
     */
    public static function queryUserAdmin($username)
    {
        $uprofile = DB::getdata("user/$username", "main");
        return $uprofile;
    }
    /**
     * 登录状态检查
     * init=>是否需要初始化
     * @return array 用户配置文件
     */
    public static function LoginCheck($init = 0)
    {
        $name = user::read()['name'];
        $thisup = user::queryUser($name);
        if ($_COOKIE['ps_login_pas'] === md5($thisup['llt'] . "SALTTTTTYYY4564..." . $thisup['password'])) {
            if ($init === 1) $GLOBALS['userprofile'] = $thisup;
            return $thisup;
        } else {
            return 0;
        }
    }

    /**
     * 登录函数
     * @return bool 是否登录成功
     */
    public static function login($name, $pas)
    {
        $name = preg_replace('/[\/\\\:\*\?\"<>\|]/', '', $name);
        $name = strtolower($name);
        $cfg = user::queryUser($name);
        if ($cfg === 0) {
            return 0;
        }
        if ($cfg['password'] === md5($pas)) {
            $GLOBALS['userprofile'] = $cfg;
            $GLOBALS['userprofile']['llt'] = time();
            $pass = md5($GLOBALS['userprofile']['llt'] . "SALTTTTTYYY4564..." . $GLOBALS['userprofile']['password']);
            setcookie("ps_login_name", $name, time() + 3600 * 48, "/");
            setcookie("ps_login_pas", $pass, time() + 3600 * 48, "/");
            $GLOBALS['username'] = $name;
            $GLOBALS['userprofile']['loginhistory'][] = [
                "time" => time(),
                "ip" => $GLOBALS['USERIP'],
                "useragent" => $_SERVER['HTTP_USER_AGENT']
            ];
            return user::saveuserchange(1);
        } else {
            return 0;
        }
    }
    /**
     * 修改用户的配置文件 $savenow=>是否立即保存
     */
    public static function change($key, $value, $savenow = 0): bool
    {
        $GLOBALS['userprofile'][$key] = $value;
        return $savenow ? user::saveuserchange() : 1;
    }
    public static function change_intval($key, $value, $savenow = 0): bool
    {
        $GLOBALS['userprofile'][$key] += $value;
        return $savenow ? user::saveuserchange() : 1;
    }
    /**
     * 给用户配置文件的某个键值添加一个新元素
     */
    public static function change_Add($key, $value, $savenow = 0): bool
    {
        $GLOBALS['userprofile'][$key][] = $value;
        return $savenow ? user::saveuserchange() : 1;
    }
    /**
     * 保存对用户的更改
     * 一般配合change()使用
     * @return int 0=>失败 1=>成功
     */
    public static function saveuserchange($logining = 0)
    {
        if (user::LoginCheck() || $logining) {
            DB::putdata("user/" . user::read()['name'], user::read()['profile'], "main");
            return 1;
        }
        return 0;
    }
    /**
     * 读取用户的配置文件，忘记有啥用了
     */
    public static function getMy($key)
    {
        $res = $GLOBALS['userprofile'][$key];
        return $res;
    }
    public static function saveuserprofie($userid, $cfg, $f = 0)
    {
        $y = DB::getdata("user/$userid", "main");
        if ((empty($y) || !is_array($cfg)) && $f === 0) return 0;
        else return DB::putdata("user/$userid", $cfg, "main");
    }
    /**
     * 获取当前用户等级
     */
    public static function is_superuser()
    {
        return user::read()['profile']['power'] >= 5;
    }
    public static function is_superuserO($id)
    {
        return self::queryUser($id)['power'] >= 5;
    }

    public static function is_teacher($above = 1)
    {
        if ($above) return user::read()['profile']['power'] >= 2;
        return user::read()['profile']['power'] == 2;
    }
    public static function is_teacherO($id, $above = 1)
    {
        if ($above) return self::queryUser($id)['power'] >= 2;
        return self::queryUser($id)['power'] >= 2;
    }

    public static function uhead($ucfg = null)
    {
        if (empty($ucfg)) {
            if (user::read()['profile']['email']) {
                return "https://weavatar.com/avatar/" . hash("sha256", user::read()['profile']['email']);
            }
        }
        if (is_array($ucfg) && !empty($ucfg['email'])) {
            return "https://weavatar.com/avatar/" . hash("sha256", $ucfg['email']);
        }
        if (is_string($ucfg) && strlen($ucfg) > 1) {
            return "https://weavatar.com/avatar/" . hash("sha256", $ucfg);
        }
        return $GLOBALS['logo'];
    }
}
class user_zone
{
    public static function query($id)
    {
        $user = user::queryUser($id);
        if ($user === 0) return 0;
        return $user['zone'] ?: [];
    }
    public static function add($id, $zone)
    {
        $zoneid = uuidGenerator("ZoneMes");
        $user = user::queryUser($id);
        if ($user === 0) return 0;
        $zone['zoid'] = $zoneid;
        $user['zone'][] = $zone;
        return user::saveuserprofie($id, $user);
    }
    public static function rm($id, $zoid)
    {
        $user = user::queryUser($id);
        if ($user === 0) return 0;
        foreach ($user['zone'] as $k => $v) {
            if ($v['zoid'] === $zoid) {
                unset($user['zone'][$k]);
                break;
            }
        }
        return user::saveuserprofie($id, $user);
    }
    public static function edit($id, $zoid, $zone)
    {
        $user = user::queryUser($id);
        if ($user === 0) return 0;
        foreach ($user['zone'] as $k => $v) {
            if ($v['zoid'] === $zoid) {
                $user['zone'][$k] = $zone;
                break;
            }
        }
        return user::saveuserprofie($id, $user);
    }
}
