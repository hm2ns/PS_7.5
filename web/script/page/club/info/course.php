<?php
view::header('社团章程');
$selfCache = queryStuCahe(user::read()['name']);
$clubid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['clubid'] ?? ''));
$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
}
else $code=clubMixedData::getCourse($clubid);
include includeViewer("headofclub");
?>
<div class="row">
    <div class="col-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <div class="card-description markdown-body" id="club-description"><?= $code['content'] ?></div>
                <?php view::jsMdLt_GetOnly("club-description") ?>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>
