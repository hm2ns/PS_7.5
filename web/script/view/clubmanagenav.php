<?php
$URI = Router::getUri(0);
$URI = end(explode("/", $URI));
$ROUTES = [
    "basic_admin" => "基本信息",
    "member_admin" => "成员视图",
    "code_admin" => "规章制度",
    "course_admin" => "计划与课程",
    "auth_admin" => "权限",
    "application_admin" => "入社申请",
    "info" => "返回"
];
if (count($clubData['members']) > $GLOBALS['MAX_CLUB_MEMEBERS']) {
    view::alert("社长您好。当前社团人数为" . count($clubData['members']) . "，超过最大限制（" . $GLOBALS['MAX_CLUB_MEMEBERS'] . "），请及时处理！", "danger");
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团管理-<?= $ROUTES[$URI] ?></h2>
                    <p class="mb-md-0">
                        <p class="m-0 text-secondary"><?= $clubData['clubid'] ?></p><?= "<span class='badge bg-info'>" . $clubData['name'], "</span> ", club::statusHTML($clubData['status']) ?>
                    </p>
                </div>
            </div>
            <?php
            if ($URI == "basic_admin") {
            ?>
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <?php
                    if ($clubData['status'] == 0) {
                        echo "<a href='?id=$clubid&confirmJoin=1' class='btn btn-success mt-2 mt-xl-0'>确认入驻</a>";
                    } elseif ($clubData['status'] >= 1) {
                        echo "<a href='?id=$clubid&quitJoin=1' class='btn btn-warning mt-2 mt-xl-0'>退出入驻</a>";
                    } else {
                        echo "<a href='#' class='btn btn-danger mt-2 mt-xl-0'>社团状态异常</a>";
                    }
                    ?>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body dashboard-tabs p-0">
                <ul class="nav nav-tabs px-4" role="tablist">
                    <?php
                    foreach ($ROUTES as $route => $name) {
                        if ($route == $URI) {
                            echo "<li class='nav-item'><a class='nav-link active' href='/club/$clubid/$route'>$name</a></li>";
                            continue;
                        }
                        echo "<li class='nav-item'><a class='nav-link' href='/club/$clubid/$route'>$name</a></li>";
                    }
                    ?>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="club" role="tabpanel" aria-labelledby="club-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-people-fill me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">成员总数</small>
                                    <h5 class="me-2 mb-0"><?= count($clubData['members']) ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">管理层人数</small>
                                    <h5 class="me-2 mb-0"><?= count($clubData['minister']) ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-award-fill me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">社长</small>
                                    <h5 class="me-2 mb-0"><?= student::stuListImplode($clubData['admins']) ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>