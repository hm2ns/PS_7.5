<?php
view::header('社团总管理-管理员');
$allClubsList = club::filter();
if ($allClubsList['status'] != "success") {
    view::alert("获取社团列表失败" . $allClubsList['message'], "danger");
    $allClubsList = [];
} else {
    $allClubsList = $allClubsList['data'];
}
$allClubs = [
    ["#", "名称", "社长","人数", "状态"]
];
$activeCNT = 0;
$joinCNT = 0;
if ($_POST['clubs']) {
    foreach ($_POST['clubs'] as $clubid) {
        $cfg = club::getInfo($clubid);
        $cfg['status'] = -2;
        club::setInfo($clubid, $cfg);
    }
    jsjump("?");
    exit;
}
foreach ($allClubsList as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    if ($td['status'] >= 1) $joinCNT++;
    if ($td['status'] >= 2) $activeCNT++;
    $allClubs[] = [
        "<input type=\"checkbox\" name=\"clubs[]\" value=\"" . $td['clubid'] . "\">",
        $td['name'],
        student::stuListImplodeWID($td['admins']),
        count($td['members']),
        club::statusHTML($td['status']) . "<a href='/club/{$td['clubid']}/info' class='badge bg-info ms-1'>主页</a>"
        ."<a href='/club/{$td['clubid']}/basic_admin' class='badge bg-danger ms-1'>管理</a>"
    ];
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团管理</h2>
                    <p class="mb-md-0">管理员页面</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-info mt-2 mt-xl-0 me-lg-2" href="/root/club_import">导入</a>
                <a class="btn btn-warning mt-2 mt-xl-0 me-lg-2" href="/root/club_export_class">按班级导出</a>
                <a class="btn btn-success mt-2 mt-xl-0" href="/root/club_export">检查 导出</a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body dashboard-tabs p-0">
                <ul class="nav nav-tabs px-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="club-tab" data-bs-toggle="tab" href="#club" role="tab" aria-controls="club" aria-selected="false">社团</a>
                    </li>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="club" role="tabpanel" aria-labelledby="club-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">总数</small>
                                    <h5 class="me-2 mb-0"><?= count($allClubs) - 1 ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">已入驻</small>
                                    <h5 class="me-2 mb-0"><?= $joinCNT ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-arrow-bar-up me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">积极活动</small>
                                    <h5 class="me-2 mb-0"><?= $activeCNT ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团列表</p>
                <form method="post">
                    <div class="d-flex p-2 m-2 border">
                        <button type="submit" class="btn btn-danger btn-sm">删除</button>
                    </div>
                    <div class="table-responsive">
                        <?php tables::super($allClubs, ['hover', 'striped']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
/*
foreach ($allClubsList as $td) {
    $clubid = $td['clubid'];
    $tApplications = application_Py::get_Club($clubid)['data'];
    $stulist = student::getStulist();
    foreach ($tApplications as $tApplication) { 
        $tApplication['name'] = $stulist[$tApplication['stuid']]['name']?:"";
        $res=application::new($clubid,$tApplication);
    }
}*/
?>