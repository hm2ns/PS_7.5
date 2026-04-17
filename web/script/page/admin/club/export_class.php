<?php
view::header('导出班级情况-社团总管理-管理员');

if (date("m") < 9) {
    $lastgrade = date("Y") - 2;
    $nowgrade = date("Y") - 1;
} else {
    $lastgrade = date("Y") - 1;
    $nowgrade = date("Y");
}
$viewinggrade = explode(",", $_GET['viewinggrade'] ?: "$lastgrade,$nowgrade") ?: [$lastgrade, $nowgrade];

foreach ($viewinggrade as $k => $value) {
    $viewinggrade[$k] = strval($value);
}
$allClubsList = club::filter();
if ($allClubsList['status'] != "success") {
    view::alert("获取社团列表失败" . $allClubsList['message'], "danger");
    $allClubsList = [];
} else {
    $allClubsList = $allClubsList['data'];
}
$STUTABLE = [
    ["年级", "班", "学号", "姓名", "社团名称", "职务"]
];
$Members = [];
$rowcfg = ["table-info"];
$stulist = student::getStulist();
$stulist_ = $stulist;
foreach ($allClubsList as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    $membercount = count($td['members']);
    if ($membercount > $GLOBALS['MAX_CLUB_MEMEBERS']) {
        $membercount = "<span class='bg-danger text-light'> > " . $membercount . " < </span>";
        view::alert($td['name'] . " 社团人数超出限制，请及时处理！", "danger");
    } elseif ($membercount > $GLOBALS['MAX_CLUB_MEMEBERS'] * 0.65) {
        $membercount = "<span class='bg-warning text-light'> > " . $membercount . " < </span>";
    }
    foreach ($td['members'] as $key => $value) {
        $xh = $value;
        $grade = substr($xh, 0, 4);
        $class = substr($xh, 4, 2);
        $name = $stulist[$xh]['name'];
        if (!$name) {
            $name = "未知";
        }
        $duty = "成员";
        if (in_array($value, $td['admins'])) {
            $duty = "社长/副社长";
        } elseif (in_array($value, $td['minister'])) {
            $duty = "部长/副部长";
        }
        if (isset($Members[$xh])) {
            $Members[$xh][0] .= " table-danger";
            $Members[$xh][5] .= " " . $td['name'];
            $Members[$xh][6] .= " " . $duty;
            $doubleAdd[$xh] = [$xh . "($name)", $Members[$xh][5]];
            continue;
        }
        $Members[$xh] = [
            $trowcfg,
            $grade,
            $class,
            $xh,
            $name,
            $td['name'],
            $duty,
        ];
        unset($stulist_[$xh]);
    }
}
if (!$_GET['noujoin']) {
    foreach ($stulist_ as $stu) {
        $xh = $stu['xh'];
        $grade = substr($xh, 0, 4);
        $class = substr($xh, 4, 2);
        $name = $stu['name'];
        if (!$name) {
            $name = "未知";
        }
        $Members[$xh] = [
            $trowcfg,
            $grade,
            $class,
            $xh,
            $name,
            "未加入社团(在班自习)",
            ""
        ];
    }
}
$Members = array_filter($Members, function ($value) use ($viewinggrade) {
    return in_array(strval($value[1]), $viewinggrade);
});
usort($Members, function ($a, $b) {
    return $a[3] <=> $b[3];
});
foreach ($Members as $key => $value) {
    $rowcfg[] = $value[0];
    unset($value[0]);
    $value = array_values($value);
    $value[0] = $value[0] . "级";
    $value[1] = $value[1] . "班";
    $STUTABLE[] = $value;
}
$mbStr = "";
foreach ($doubleAdd as $key => $value) {
    $mbStr .= $value[0] . "同时加入了" . $value[1] . "。<br>\n";
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团管理</h2>
                    <p class="mb-md-0">按班级导出</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/root/club_manage">返回管理</a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 stretch-card">
        <div class="card">
            <div class="card-body">
                <p class="card-title">重复加入检测</p>
                <?= $mbStr ?>
            </div>
        </div>
    </div>
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">数据设置</h4>
                <form class="row">
                    <div class="col-4">
                        <label>要查看的级部</label>
                        <input type="text" name="viewinggrade" value="<?= $_GET['viewinggrade'] ?: "$lastgrade,$nowgrade" ?>" placeholder="输入级部，逗号分隔" class="form-control">
                    </div>

                    <div class="col-4">
                        <label>是否查看未加入社团的成员</label>
                        <select name="viewujoin" class="form-control">
                            <option value="1">不包含</option>
                            <option value="" selected>包含</option>
                        </select>
                    </div>

                    <div class="col-4">
                        <label for="exp">确定</label>
                        <button class="btn btn-primary form-control">应用设置</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">导出数据</h4>
                <div class="row">
                    <div class="col-4">
                        <label for="filename">文件名</label>
                        <input type="text" id="filename" value="各班级社团正式成员信息 <?= getDate_full(time()) ?>" placeholder="输入文件名" class="form-control">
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
                        <?php $tid = tables::super($STUTABLE, ['hover', 'striped'], $rowcfg, [], count($STUTABLE)) ?>
                    </div>
                </form>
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
            const filename = document.getElementById('filename').value || '各班级社团信息导出结果';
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