<?php
view::header('社团申请管理');

$pageID = "application_admin";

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

$tabledata = [
    ["申请时间", "学号", "姓名", "个人简介", "状态"]
];
$applications = application::get_Club($clubid);
foreach ($applications['data'] as $application) {
    $order = application::statusHTML($application['status']);
    if (1 || $application['status'] == 0) {
        $order = "<a href='./review?stuid=$application[stuid]'>" . $order . "</a>";
    }
    $tabledata[] = [
        getDate_full($application['apply_time']),
        $application['stuid'],
        student::getNameById($application['stuid']),
        mb_substr($application['profile'], 0, 60),
        $order
    ];
}
if($_GET["combine"]==1 && $GLOBALS['STOPMEMBERADD'] != 1){
    $stuCntBefore  = count($clubData['members']);
    foreach ($applications['data'] as $application) {
        if ($application['status'] == 1) {
            $clubData['members'][] = $application['stuid'];
        }
    }
    $clubData['members'] = array_unique($clubData['members']);
    $clubData['members'] = array_values($clubData['members']);
    club::setInfo($clubid, $clubData);
    view::alert("已合并社员名单，共有" . ($stuCntBefore - count($clubData['members'])) . "人被加入名单","success");
}

include includeViewer("clubmanagenav");
?>

<div class="row">
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">数据合并</h4>
                <div class="row">
                    <div class="col-md-4 col-lg-3">
                        <a href="?combine=1" class="btn btn-success">将已通过审核的新社员加入成员列表</a>
                    </div>
                    <div class="col-md-8 col-lg-9">
                        此操作将会把将通过审核的申请加入社员名单中。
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
                        <input type="text" id="filename" value="<?= $clubData['name'] ?> 报名申请结果 <?= getDate_full(time()) ?>" placeholder="输入文件名" class="form-control">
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
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">入社申请列表</p>
                <div class="table-responsive">
                    <?php
                    $tid = tables::super($tabledata, ['table-hover', "table-striped",], [], [], 20);
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>
<script src="/static/js/xlsx.full.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const exportBtn = document.getElementById('export-btn');
        const statusBar = document.getElementById('status-bar');

        exportBtn.addEventListener('click', function() {
            // 获取用户输入
            const filename = document.getElementById('filename').value || '社团报名申请结果';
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