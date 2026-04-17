<?php
function includeGLib($libname)
{
    //return "../global/lib/$libname.php";
    return "./script/glib/$libname.php";
}

include includeGLib("main");

include includeLib("data");
include includeGLib("remote");

include includeGLib("basic/time");
include includeGLib("basic/router");
include includeGLib("view/view");
include includeGLib("view/buttons");
include includeGLib("view/tables");

include includeGLib("basic/user2");
include includeGLib("qm/student");
include includeGLib("basic/email");

include includeLib("club");
include includeLib("joinclub");
include includeLib("article");
include includeLib("notifi");

$GLOBALS['titleSuffix'] = "-学生综合服务平台";
$GLOBALS['logo'] = "https://assets.cookie987.top/zsvstudio/ui7/static/image/tool/logo.webp";
$GLOBALS['logo_long'] = "https://assets.cookie987.top/zsvstudio/ui7/static/image/tool/zbsytextlogo.png";
$GLOBALS["messages"] = [];
$notifis = notification::getNotifications(user::read()['name'])?:[];
//var_dump($notifis);
if($notifis){
    $GLOBALS['activeMB'] = true;
}
foreach ($notifis as $notifi) {
    $notifi = notification::UnZIPMes($notifi);
    $vv= [
        "url" => $notifi['related_id'],
        "title" => $notifi['title'],
        "content" => $notifi['content'],
        "icon" => "bell"
    ];
    if($notifi['type']=='article'){
        $vv['url'] = "/article/".$notifi['related_id'];
        $vv['title'] = "文章: ".$vv['title'];
    }elseif($notifi['type']=='club'){
        $vv['url'] = "/club/".$notifi['related_id']."/info";
        $vv['title'] = "社团: ".$vv['title'];
    }elseif($notifi['type']==='comment'){
        $vv['url'] = "/article/".$notifi['related_id'];
        $vv['icon'] = "chat-dots-fill";
    }
    $GLOBALS['messages'][] = $vv;
}

$GLOBALS['MAX_CLUB_MEMEBERS'] = 60;
$GLOBALS['DEFAULT_COVER'] ="https://assets.cookie987.top/zsvstudio/ui7/static/image/tool/zbsygate.jpg";