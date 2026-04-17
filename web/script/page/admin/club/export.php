<?php
view::header('数据检查与导出-社团总管理-管理员');
$allClubsList = club::filter();
if ($allClubsList['status'] != "success") {
    view::alert("获取社团列表失败" . $allClubsList['message'], "danger");
    $allClubsList = [];
} else {
    $allClubsList = $allClubsList['data'];
}
$allClubs = [
    ["#", "名称", "社长", "部长", "成员", "总人数", "状态"]
];
$activeCNT = 0;
$joinCNT = 0;
$MemberCNT = [];
$stulist = student::getStulist();
function imploadestus($list)
{
    global $stulist;
    $str = "";
    foreach ($list as $value) {
        $str .= ($stulist[$value]['name']?:"未知") . "(" . $value . "),";
    }
    $str = rtrim($str, ",");
    return $str;
}
foreach ($allClubsList as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    if ($td['status'] >= 1) $joinCNT++;
    if ($td['status'] >= 2) $activeCNT++;
    $membercount = count($td['members']);
    if ($membercount > $GLOBALS['MAX_CLUB_MEMEBERS']) {
        $membercount = "<span class='bg-danger text-light'> > " . $membercount . " < </span>";
        view::alert($td['name'] . " 社团人数超出限制，请及时处理！", "danger");
    } elseif ($membercount > $GLOBALS['MAX_CLUB_MEMEBERS'] * 0.65) {
        $membercount = "<span class='bg-warning text-light'> > " . $membercount . " < </span>";
    }
    foreach ($td['members'] as $key => $value) {
        $MemberCNT[$value] = ($MemberCNT[$value] ?? 0) + 1;
    }
    $allClubs[] = [
        "<input type=\"checkbox\" name=\"clubs[]\" value=\"" . $td['clubid'] . "\">",
        $td['name'],
        student::stuListImplodeWID($td['admins']),
        student::stuListImplodeWID($td['minister']),
        student::stuListImplodeWID($td['members']),
        $membercount,
        club::statusHTML($td['status'])
    ];
}
$mbStr = "";
foreach ($MemberCNT as $key => $value) {
    if ($value > 1) {
        $mbStr .= student::getNameById($key) . "($key) 同时参加了 $value 个社团。<br>";
    }
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团管理</h2>
                    <p class="mb-md-0">数据检查与导出</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/root/club_manage">返回管理</a>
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
                                    <small class="mb-1 text-muted">参与人数</small>
                                    <h5 class="me-2 mb-0"><?= count($MemberCNT) ?></h5>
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
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">导出数据</h4>
                <div class="row">
                    <div class="col-4">
                        <label for="filename">文件名</label>
                        <input type="text" id="filename" value="社团正式成员信息 <?= getDate_full(time()) ?>" placeholder="输入文件名" class="form-control">
                    </div>

                    <div class="col-4">
                        <label for="filetype">文件格式</label>
                        <select id="filetype" class="form-control">
                            <option value="xlsx">XLSX (Excel)</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>

                    <div class="col-4">
                        <label for="exp">确定</label>
                        <button id="export-btn" class="btn btn-primary form-control">导出表格</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-12 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团列表</p>
                <form method="post">
                    <div class="table-responsive">
                        <?php $tid = tables::super($allClubs, ['hover', 'striped']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-12 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">重复加入检测</p>
                <?= $mbStr ?>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>
<style>
    table td {
        max-width: 100px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
</style>
<script src="/static/js/xlsx.full.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const exportBtn = document.getElementById('export-btn');
        const statusBar = document.getElementById('status-bar');

        exportBtn.addEventListener('click', function() {
            // 获取用户输入
            const filename = document.getElementById('filename').value || '社团基本信息导出结果';
            const fileType = document.getElementById('filetype').value;

            // 获取表格元素
            const table = document.getElementById('<?= $tid ?>');

            try {
                // 创建工作簿
                const wb = XLSX.utils.book_new();

                // 将表格转换为工作表
                const ws = XLSX.utils.table_to_sheet(table);

                // 将工作表添加到工作簿
                XLSX.utils.book_append_sheet(wb, ws, "RES");

                // 生成文件并下载
                if (fileType === 'csv') {
                    // 导出为CSV
                    const csv = XLSX.utils.sheet_to_csv(ws);
                    const blob = new Blob([csv], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const link = document.createElement("a");
                    const url = URL.createObjectURL(blob);

                    link.setAttribute("href", url);
                    link.setAttribute("download", `${filename}.csv`);
                    link.style.visibility = 'hidden';

                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } else {
                    // 导出为XLSX
                    XLSX.writeFile(wb, `${filename}.xlsx`);
                }

                // 更新状态栏
                statusBar.textContent = `导出成功: ${filename}.${fileType}`;
                statusBar.style.color = '#27ae60';

            } catch (error) {
                // 错误处理
                statusBar.textContent = `导出失败: ${error.message}`;
                statusBar.style.color = '#e74c3c';
                console.error('导出错误:', error);
            }
        });
    });
</script>