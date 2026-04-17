<?php
// 定义一个nulla数组，用于存放空值
define("nulla", array());
// 定义一个notdata数组，用于存放需要忽略的文件
$notdata = array(".", "..", "Thumbs.db", "0.hid", "emp");
// 定义一个DB类
class DB
{
    // 读取优化：OPcache + 安全校验
    public static function getData($path, $domain = "main")
    {
        $basePath = realpath("../data/$domain");
        $fullPath = realpath("$basePath/$path.php");

        // 阻止路径遍历
        if (strpos($fullPath, $basePath) !== 0 || !file_exists($fullPath)) {
            return [];
        }

        // 隔离作用域执行（避免污染全局）
        return (static function () use ($fullPath) {
            return require $fullPath;
        })();
    }

    public static function putdata($dataname, $data, $domin = "main")
    {
        $base = realpath("../data/$domin");
        $datapath = "$base/$dataname.php";

        // 防止目录遍历
        if (strpos($datapath, $base) !== 0) {
            throw new Exception("Invalid path");
        }

        $content = "<?php return " . var_export($data, true) . ";";
        $result = file_put_contents($datapath, $content, LOCK_EX);

        // 清除 OPcache
        if ($result && function_exists('opcache_invalidate')) {
            opcache_invalidate($datapath, true);
        }

        return $result;
    }
    public static function rmdata($dataname, $domin = "main", $jumpsec = 0)
    {
        if ($jumpsec != 0) {
            $dataname = str_replace("../", "", $dataname);
        }
        // 定义一个变量，用于存放存放数据的路径
        $datapath = "../data/$domin/$dataname.php";
        // 判断路径是否存在，如果不存在，或者不是一个目录，则返回nulla数组
        if (file_exists($datapath) && !is_dir($datapath)) {
            return unlink($datapath);
        }
        // 删除文件
        // 返回删除是否成功
        return 0;
    }
    public static function scanName($base, $domin = "main", $jumpsec = 0)
    {
        if ($jumpsec != 0) {
            $base = str_replace("../", "", $base);
        }
        $dir = "../data/$domin/$base/";
        $data = [];
        //判断路径合法性
        if (!file_exists($dir) || !is_dir($dir)) {
            return nulla;
        }
        $r = scandir($dir);
        foreach ($r as $k => $v) {
            //去除.. . 系统文件 *.db *.hid(正则表达式)
            if ($v === "." || $v === ".." || $v === "0.hid" || preg_match("/^.*\.db$/", $v) || preg_match("/^.*\.hid$/", $v)) {
                //删除$r的该元素
                continue;
            } else {
                $v = str_replace(".php", "", $v);
                $data[] = $v;
            }
        }
        //返回$r
        return $data;
    }
    public static function createbase($path, $basename, $domin = "main")
    {
        return mkdir("../data/$domin/$path/$basename");
    }
    
    public static function exi($path, $domin = "main", $jumpsec = 0)
    {
        if (!$jumpsec) {
            $path = str_replace("../", "", $path);
        }
        return file_exists("../data/$domin/$path");
    }
    public static function countName($base, $domin = "main", $jumpsec = 0)
    {
        if ($jumpsec != 0) {
            $base = str_replace("../", "", $base);
        }
        return count(DB::scanName($base, $domin));
    }
}
