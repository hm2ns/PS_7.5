<?php
view::header('社团基本信息管理');
$pageID = "basic";

$selfCache = queryStuCahe(user::read()['name']);
$clubid = $GLOBALS['PATH_VAR']['clubid'] ?? '';
if (!$clubid) {
    view::alert("社团ID无效");
    view::foot();
    exit();
}

$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
    view::foot();
    exit();
}

$auth = clubMixedData::getAuth($clubid);
$isAdmin = false;
foreach ($selfCache["data"]['clubs'] as $club) {
    if ($club['clubid'] == $clubid && $club['level'] >= $auth[$pageID]) {
        $isAdmin = true;
        break;
    }
}

include includeViewer("clubmanagenav");

if (!$isAdmin && !user::is_superuser()) {
    view::alert("该页面需要" . club::roleHTML($auth[$pageID]) . "级以上权限才能进行此操作");
    view::foot();
    exit();
}


if ($clubData['status'] < 0) {
    view::alert("当前社团暂时无法更改信息");
} else {
    if ($_POST['action']) {
        if (!user::is_superuser() && $GLOBALS['STOPMEMBERADD'] == 1) {
            view::alert("社团成员修改已被管理员禁止", "danger", 500000);
            view::foot();
            exit();
        }
        $act = $_POST['action'];
        switch ($act) {
            case 'del':
                $stus = $_POST['stus'];
                if (empty($stus)) {
                    view::alert("请选择要删除的成员");
                    break;
                }
                $clubData['members'] = array_diff($clubData['members'], $stus);
                if (club::setInfo($clubid, $clubData))
                    view::alert("删除成功,已删除：" . student::stuListImplodeWID($stus), "success");
                else
                    view::alert("数据库失败", "danger");
                break;
            case 'setMinitser':
                $stus = $_POST['stus'];
                if (empty($stus)) {
                    view::alert("请选择要设置的成员");
                    break;
                }
                $clubData['minister'] = array_merge($clubData['minister'], $stus);
                $clubData['minister'] = array_values(array_unique($clubData['minister']));
                //从社长中删除
                $clubData['admins'] = array_diff($clubData['admins'], $stus);
                if (club::setInfo($clubid, $clubData))
                    view::alert("设置成功,已将以下学生设置为部长：" . student::stuListImplodeWID($stus), "success");
                else
                    view::alert("数据库失败", "danger");
                break;
            case 'setAdmin':
                $stus = $_POST['stus'];
                if (empty($stus)) {
                    view::alert("请选择要设置的成员");
                    break;
                }
                $clubData['admins'] = array_merge($clubData['admins'], $stus);
                $clubData['admins'] = array_values(array_unique($clubData['admins']));
                if (club::setInfo($clubid, $clubData))
                    view::alert("设置成功,已将以下学生设置为社长：" . student::stuListImplodeWID($stus), "success");
                else
                    view::alert("数据库失败", "danger");
                break;
            case 'setMember':
                $stus = $_POST['stus'];
                if (empty($stus)) {
                    view::alert("请选择要设置的成员");
                    break;
                }
                //从管理员和社长中删除
                $clubData['admins'] = array_diff($clubData['admins'], $stus);
                $clubData['minister'] = array_diff($clubData['minister'], $stus);
                if (club::setInfo($clubid, $clubData)) {
                    view::alert("设置成功,已将以下学生设置为普通成员：" . student::stuListImplodeWID($stus), "success");
                } else {
                    view::alert("数据库失败", "danger");
                }
                break;
            case 'add':
                $stuid = $_POST['newstuid'];
                if (!$stuid) {
                    view::alert("请输入学号");
                    break;
                }
                if (strpos($stuid, ",")) {
                    $stus = explode(",", $stuid);
                } else {
                    $stus = [$stuid];
                }
                foreach ($stus as $stuid) {
                    if (in_array($stuid, $clubData['members'])) {
                        view::alert("$stuid 已存在");
                        continue;
                    }
                    if (empty(student::stuQuery($stuid))) {
                        view::alert("学号 $stuid 不存在");
                        continue;
                    }
                    $clubData['members'][] = $stuid;
                    $suss[] = $stuid;
                }
                if (empty($suss)) {
                    view::alert("没有成功添加任何成员", "warning");
                    break;
                } else {
                    $clubData['members'] = array_values(array_unique($clubData['members']));
                }
                if (club::setInfo($clubid, $clubData))
                    view::alert("添加成功:" . student::stuListImplodeWID($suss), "success");
                else
                    view::alert("数据库失败", "danger");
                break;
        }
    }
    $MemberTableData = [["#", "学号", "姓名", "身份"]];
    $rowCfg = [];

    function checkH($stuid)
    {
        return "<input type=\"checkbox\" name=\"stus[]\" value=\"$stuid\">";
    }

    foreach ($clubData['admins'] as $member) {
        $MemberTableData[] = [
            checkH($member),
            $member,
            student::getNameById($member),
            club::roleHTML(9)
        ];
    }

    $clubData['minister'] = array_diff($clubData['minister'], $clubData['admins']);

    foreach ($clubData['minister'] as $member) {
        $MemberTableData[] = [
            checkH($member),
            $member,
            student::getNameById($member),
            club::roleHTML(3)
        ];
    }

    //删除成员中的admins
    $clubData['members'] = array_diff($clubData['members'], $clubData['admins']);
    $clubData['members'] = array_diff($clubData['members'], $clubData['minister']);


    foreach ($clubData['members'] as $member) {
        $MemberTableData[] = [
            checkH($member),
            $member,
            student::getNameById($member),
            club::roleHTML(1)
        ];
    }
}

?>

<div class="row">
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">导出数据</h4>
                <div class="row">
                    <div class="col-4">
                        <label for="filename">文件名</label>
                        <input type="text" id="filename" value="<?= $clubData['name'] ?> 成员名单 <?= getDate_full(time()) ?>" placeholder="输入文件名" class="form-control">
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
                        <button id="export-btn" class="btn btn-inverse-primary form-control">导出表格</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <form method="post">
        <?php
        if (user::is_superuser() || $GLOBALS['STOPMEMBERADD'] != 1) {
        ?>
            <div class="col-md-12 stretch-card mb-4">
                <div class="card">
                    <div class="card-body">
                        <p class="card-title">操作</p>
                        <div class="d-flex  flex-wrap">
                            <button type="submit" name="action" value="del" class="btn btn-inverse-danger me-2 mb-1">删除成员</button>
                            <button type="submit" name="action" value="setMinitser" class="btn btn-inverse-warning me-2 mb-1">设置为部长</button>
                            <button type="submit" name="action" value="setAdmin" class="btn btn-inverse-info me-2 mb-1">设置为社长</button>
                            <button type="submit" name="action" value="setMember" class="btn btn-inverse-primary me-2 mb-1">设置为普通成员</button>
                            <div class="d-flex mb-1">
                                <input type="text" name="newstuid" placeholder="输入学号" class="form-control me-1" style="max-width:200px">
                                <button type="submit" name="action" value="add" class="btn btn-inverse-success">添加成员</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php

        }
        ?>
        <div class="col-md-12 stretch-card mb-4">
            <div class="card">
                <div class="card-body">
                    <p class="card-title">正式成员列表</p>
                    <div class="table-responsive">
                        <?php
                        $tid = tables::super(
                            $MemberTableData,
                            ['table-hover', "table-striped"],
                            ["table-primary"],
                            [],
                            20
                        );
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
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
            const filename = document.getElementById('filename').value || '社团成员名单';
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