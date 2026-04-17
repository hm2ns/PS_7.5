<?php
view::header('活动总管理-管理员');
$allAcsList = activity::filter();
if ($allAcsList['status'] != "success") {
    view::alert("获取活动列表失败" . $allAcsList['message'], "danger");
    $allAcsList = [];
} else {
    $allAcsList = $allAcsList['data'];
}
$allAcs = [
    ["#", "名称", "描述", "状态"]
];
$waitcnt = 0;
$actingcnt = 0;
$endcnt = 0;
if ($_POST['activities']) {
    foreach ($_POST['activities'] as $activityid) {
        $cfg = activity::getInfo($activityid);
        $cfg['status'] = -2;
        activity::setInfo($activityid, $cfg);
    }
    jsjump("?");
    exit;
}
foreach ($allAcsList as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < -1) {
        continue;
    }
    if ($td['acttime'] < time()) {
        $waitcnt++;
    } elseif ($td['endtime'] < time()) {
        $actingcnt++;
    } else {
        $endcnt++;
    }
    $allAcs[] = [
        "<input type=\"checkbox\" name=\"activities[]\" value=\"" . $td['activityid'] . "\">",
        $td['name'],
        $td['description'],
        activity::statusHTML($td['status'])
    ];
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>活动管理</h2>
                    <p class="mb-md-0">管理员页面</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-info mt-2 mt-xl-0" href="/activity/new">创建</a>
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
                        <a class="nav-link active" id="activity-tab" data-bs-toggle="tab" href="#activity" role="tab" aria-controls="activity" aria-selected="false">活动</a>
                    </li>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="activity" role="tabpanel" aria-labelledby="activity-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">总数</small>
                                    <h5 class="me-2 mb-0"><?= count($allAcs) - 1 ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-calendar-plus me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">计划</small>
                                    <h5 class="me-2 mb-0"><?= $waitcnt ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-hourglass-split me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">进行中</small>
                                    <h5 class="me-2 mb-0"><?= $actingcnt ?></h5>
                                </div>
                            </div>
                            <div class="d-flex py-3 border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-calendar-x me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">已结束</small>
                                    <h5 class="me-2 mb-0"><?= $endcnt ?></h5>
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
                <p class="card-title">活动列表</p>
                <form method="post">
                    <div class="d-flex p-2 m-2 border">
                        <button type="submit" class="btn btn-danger btn-sm">删除</button>
                    </div>
                    <div class="table-resopnsive">
                        <?php tables::super($allAcs, ['hover', 'striped']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>