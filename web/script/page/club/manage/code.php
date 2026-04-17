<?php
view::header('社团章程管理');
$pageID = "code";

$selfCache = queryStuCahe(user::read()['name']);
$clubid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['clubid'] ?? ''));
$clubData = "";
$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
    view::foot();
    exit();
}
$auth = clubMixedData::getAuth($clubid);

foreach ($selfCache["data"]['clubs'] as $club) {
    if ($club['clubid'] == $clubid && $club['level'] >= $auth[$basic]) {
        $isAdmin = true;
        break;
    }
    $isAdmin = false;
}
if (!$isAdmin && !user::is_superuser()) {
    view::alert("该页面需要" . club::roleHTML($auth[$pageID]) . "级以上权限才能进行此操作");
    view::foot();
    exit();
}
include includeViewer("clubmanagenav");

$code = clubMixedData::getCodes($clubid);

if($_POST['code']){
    $code["content"] = $_POST['code'];
    $code["creator"] = user::read()['name'];
    $code["time"] = time();
    $code["history"][] = [
        "creator" => user::read()['name'],
        "time" => time()
    ];
    clubMixedData::setCodes($clubid, $code);
}
?>

<form method="post" class="row">
    <div class="col-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">社团章程</h4>
                <p class="card-description">
                    支持使用markdown格式
                    <a href="https://www.word2md.net/zh#google_vignette">转换word文件为markdown</a>
                </p>
                <?php view::aceeditor($code['content'], "markdown", 0, "code"); ?>
                <input type="submit" class="btn btn-primary" value="保存">
                </p>
            </div>
        </div>
    </div>
</form>

<?php
view::foot();
?>