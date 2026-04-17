<?php
view::header('导入社团-管理员');
if ($_POST['import']) {
    $datas = explode("\n", $_POST['import']);
    $cnt = 0;
    foreach ($datas as $data) {
        $data = trim($data);
        if ($data == "") continue;
        $data = explode("\t", $data);
        if (count($data) < 2) {
            view::message("导入失败：数据格式错误" . $data[0]);
        } else {
            $clubname = $data[0];
            $cfg = [];
            $cfg["name"] = $clubname;
            $admin = $data[1];
            if (mb_strlen($admin, "UTF8") > 2) {
                $adminname = substr($admin, 0, -2);
                $adminclass = intval(substr($admin, -2));
                $querys = student::stuQuery($adminname);
                if (!empty($querys)) {
                    $admin = array_filter($querys, function ($v) use ($adminclass) {
                        return $v['class'] == $adminclass;
                    });
                    $admin = array_values($admin)[0];
                    if (empty($admin)) {
                        view::message("$clubname 社长$adminname ，自动匹配失败");
                    } else {
                        $cfg['admins'][] = $admin["xh"];
                        $cfg["members"][] = $admin["xh"];
                        if (club::new($cfg)) {
                            $cnt++;
                        } else {
                            view::message("$clubname 导入失败：系统错误");
                        }
                    }
                } else {
                    view::message("$clubname 由于未知社长$adminname ，导入失败");
                }
            } else {
                view::message("$clubname 由于未知社长，导入失败");
            }
        }
    }
    view::addMessage("$cnt 个社团导入成功", "导入成功", "check", "/club_manage", 1);
    saveData();
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团导入</h2>
                    <p class="mb-md-0">管理员页面</p>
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
                <p class="card-title">导入</p>
                <p>顺序: 社团名称 社长</p>
                <form method="post">
                    <textarea name="import" class="form-control" rows="10"></textarea>
                    <button type="submit" class="btn btn-success m-2">确定</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>