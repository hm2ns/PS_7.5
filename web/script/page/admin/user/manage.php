<?php
$users = DB::scanName("user");
function getstau($user)
{
    if ($user['ban'] === 1) {
        return "已封禁";
    }
    if ($user['unlink'] === 1) {
        return "已删除";
    }
    if ($user['power'] >= 5) {
        return "管理员";
    }
    if ($user['power'] > 1) {
        return "班主任";
    }
    if ($user['power'] === 1) {
        return "正常";
    }
    return "未知";
}
function getcolor($user)
{
    switch (getstau($user)) {
        case "已封禁":
            return " table-danger";
        case "管理员":
            return " table-success";
        case "班主任":
            return " table-primary";
        case "未知":
            return " table-warning";
    }
}
$tokenK = TempToken("ZSVUSERMANAGETOKEN###$$"); // TOKEN:有效时间-1分钟
view::header("用户列表"); ?>
<div class="container">
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div>
                        <p>
                            已注册用户：<?= count($users) ?>
                            <a href="/user_import">导入</a>
                        </p>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover tbale-striped" id="usr">
                            <thead>
                                <tr class="table-info">
                                    <th>ID</th>
                                    <th>昵称</th>
                                    <th>状态</th>
                                    <th>编辑</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $k) {
                                    if (user::read()['name'] === strtolower($k)) continue;
                                    $v = user::queryUserAdmin($k);
                                    if (getstau($v) === '已删除' || user::read()['name'] === $k) continue;
                                ?>
                                    <tr class="<?= getcolor($v) ?>">
                                        <td><?= $k ?></td>
                                        <td><?= $v['nick'] ?></td>
                                        <td><?=$v['power'],"-", getDate_ToNow($v['llt']) ?></td>
                                        <td>
                                            <a href="/user_cr_rm?m=rm&uid=<?= $k ?>&key=<?=$tokenK?>">删除</a>
                                            <a href="/user_edit?uid=<?= $k ?>&key=<?=$tokenK?>">编辑</a>
                                            <a href="/user_cr_rm?m=ca&uid=<?= $k ?>&key=<?=$tokenK?>">管理员</a>
                                            <a href="/user_cr_rm?m=ban&uid=<?= $k ?>&key=<?=$tokenK?>">Ban/Unban</a>
                                        </td>
                                    </tr>
                                <?php         } ?>
                            </tbody>
                        </table>
                    </div>
                    <?php tables::JQDataTable("usr") ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php view::foot(); ?>