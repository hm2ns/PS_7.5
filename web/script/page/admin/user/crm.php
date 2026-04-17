<?php
function back()
{
    global $cuser, $cuid;
    user::saveuserprofie($cuid, $cuser);
    jsjump("/user_manage");
}
$AT = TempToken("ZSVUSERMANAGETOKEN###$$");
if($_GET['key']!=$AT){
    view::alert("ERROR:TOKEN已失效，请重试！");
    view::B403();
    exit;
}
if ($_GET['uid']) {
    $cuser = user::queryUserAdmin($_GET['uid']);
    $cuid = $_GET['uid'];
}
if (empty($cuser)) {
    alert("ERROR:UID");
    jsjump("/user_manage");
    exit;
}
switch ($_GET['m']) {
    case "rm":
        $cuser['unlink'] = 1;
        back();
        break;
    case "ban":
        if ($cuser['ban'] === 1) $cuser['ban'] = 0;
        else $cuser['ban'] = 1;
        back();
        break;
    case "ca":
        if ($cuser['power'] === 5) {
            if($cuser['type']=="bzr")
                $cuser['power'] = 2;
            else
                $cuser['power'] = 1;
        } else $cuser['power'] = 5;
        back();
        break;
}
