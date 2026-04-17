<?php
$stuinfoServerIp = "http://127.0.0.1:8888/";
class student
{
    static public function remote($uri, $raw = 0)
    {
        global $stuinfoServerIp;
        $url = $stuinfoServerIp . $uri;
        //$url = urlencode($url);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        curl_close($ch);
        if ($raw) return $output;
        return json_decode($output, true) ?? $output;
    }
    static public function setStulist($new)
    {
        DB::putdata("list", $new, "students");
        return self::remote("reload") === "OK";
    }
    static public function getStulist()
    {
        return self::remote("list");
    }
    static public function getIdByMd5($xh)
    {
        $xh = strtoupper($xh);
        $xh = urlencode($xh);
        $idbymd5 = self::remote("md5/$xh");
        if (!$idbymd5) return false;
        return $idbymd5[0]["xh"];
    }
    static public function getMd5ByID($xh)
    {
        return self::remote("list/$xh")['md5'] ?: false;
    }

    static public function getNameById($id)
    {
        $id = strtoupper($id);
        $id = urlencode($id);
        $list = self::remote("list/$id");
        if (!$list) return "未知";
        return $list['name'] ?: "未知";
    }
    static public function getIdByName($name)
    {
        $name = urlencode($name);
        $list = self::remote("name/$name");
        $class = [];
        foreach ($list as $key => $value) {
            $class[] = $value['xh'];
        }
        //去重
        $class = array_unique($class);
        return $class;
    }
    static public function getClassByName($name)
    {
        $name = urlencode($name);
        $list = self::remote("name/$name");
        $class = [];
        foreach ($list as $key => $value) {
            $class[] = $value['class'];
        }
        //去重
        $class = array_unique($class);
        return $class;
    }

    static public function stuQuery($id)
    {
        $id = strtoupper($id);
        $id = urlencode($id);
        return self::remote("search/$id");
    }

    static public function stuListImplode($list)
    {
        $str = "";
        foreach ($list as $value) {
            $str .= self::getNameById($value) . ",";
        }
        $str = rtrim($str, ",");
        return $str;
    }

    static public function stuListImplodeWID($list)
    {
        $str = "";
        foreach ($list as $value) {
            $str .= self::getNameById($value) . "(" . $value . "),";
        }
        $str = rtrim($str, ",");
        return $str;
    }
}
