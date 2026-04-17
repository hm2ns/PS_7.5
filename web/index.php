<?php
//首先检查目标，防止CSRF
function get_referer()
{
    $url = $_SERVER["HTTP_REFERER"]; //获取完整的来路URL   
    $str = str_replace("http://", "", $url); //去掉http://  
    $str = str_replace("https://", "", $str); 
    $strdomain = explode("/", $str); // 以“/”分开成数组   
    $domain = $strdomain[0]; //取第一个“/”以前的字符  
    return $domain;
}
if(!in_array(get_referer(), ["","zsvstudio.top","peersupport.zsvstudio.top","psl.zsvstudio.top"])){
    //header("HTTP/1.1 500");
    //echo "检测到您可能通过错误的方式访问本网站，请确认您正在访问的路径是安全的。或<a href='https:\/\/peersupport.zsvstudio.top/'>点击此处访问！</a>";
    //exit;
}
if (file_exists("STOPLOCK")) {
    echo "同学您好，PeerSupport当前正在进行停机维护，请您耐心等待！\r\n<br>" . date("Y-m-d H:i:s");
    exit;
}
if (file_exists("devlock")) {
    $GLOBALS['devmode'] = 1;
}
if (file_exists("VERSION")) {
    $GLOBALS['VERSION'] = file_get_contents("VERSION");
}
if(file_exists("STOPJOINCLUB")){
    $GLOBALS['STOPJOINCLUB'] = 1;
}
if(file_exists("STOPMEMBERADD")){
    $GLOBALS['STOPMEMBERADD'] = 1;
}

$GLOBALS['ENV'] = "PeerSupprt";

$erlogs = "";
function ERLOG($str)
{
    global $erlogs;
    $erlogs .= $str . "\n";
}

$banIP = [];
error_reporting(E_ALL ^ E_NOTICE);
include "./script/lib/main.php";
Router::loadRouteMap();
$p = user::LoginCheck(1);

$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $_SERVER['REMOTE_ADDR'];
$GLOBALS['USERIP'] = $ip;
$logline = "[" . date("Y-m-d H:i:s") . "] " . $ip . " " . $GLOBALS['ENV'] . " " . user::read()['name'] . " " . $_SERVER['REQUEST_URI'] . "\n";
//将log添加到文件‘[yyyymmdd].log’中
file_put_contents('../files/logs/' . date('Ymd') . '.vlog', $logline, FILE_APPEND);
if (in_array($ip, $banIP)) {
    header("HTTP/1.1 500");
    echo "500 SERVER ERROR";
    exit;
}
$safereq = requestDecode();
if (!user::is_superuser()) {
    $_POST = $safereq['POST'];
    $_GET = $safereq['GET'];
}
$mypower = $p['power'];
include includePage(Router::GetScriptPath(Router::getUri(), $mypower));

if ($erlogs != "") {
    $logline = "[" . date("Y-m-d H:i:s") . "] " . $ip . " " . $GLOBALS['ENV'] . " " . user::read()['name'] . " " . $_SERVER['REQUEST_URI'] . $erlogs . "\n<<<END>>>\n\n";
    file_put_contents('../files/logs/' . date('Ymd') . '.elog', $logline, FILE_APPEND);
}
