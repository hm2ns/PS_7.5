<?php
view::header('搜索');
$q = htmlspecialchars(trim($_GET['q'] ?? ''));
if ($q == '') {
    view::alert('请输入搜索内容');
    $result = [
        "activities" => [],
        "clubs" => []
    ];
} else {
    $result = GlobalSearch($q)['data'];
}
$allClubs = [
    ["#", "名称", "社长", "状态"]
];
$cnt = 1;
foreach ($result['clubs'] as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    $allClubs[] = [
        $cnt++,
        $td['name'],
        student::stuListImplode($td['admins']),
        club::statusHTML($td['status']) . "<a href='/club/{$td['clubid']}/info' class='badge bg-info ms-1'>社团主页</a>"
    ];
}
$allActivities = [
    ["#", "名称", "描述","状态"]
];
$cnt = 1;
foreach ($result['activities'] as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    $allActivities[] = [
        $cnt++,
        $td['name'],
        mb_strlen($td['description'])>20?mb_substr($td['description'],0,20)."…":$td['description'],
        activity::statusHTML($td) . "<a href='/activity/{$td['activityid']}/info' class='badge bg-info ms-1'>活动主页</a>"
    ];
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>全局搜索,</h2>
                    <p class="mb-md-0">在活动和社团中搜索：<?= $q ?></p>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团</p>
                <div class="table-responsive">
                    <?php $clubstableid = tables::super($allClubs, ['hover', 'striped'], [], [], 5) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">活动</p>
                <div class="table-responsive">
                    <?php $clubstableid = tables::super($allActivities, ['hover', 'striped'], [], [], 5) ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>