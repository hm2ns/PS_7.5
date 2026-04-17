<?php
if ($_POST['orgidata']) {
    $data = explode("\n", $_POST['orgidata']);
    $cnt = 0;
    foreach ($data as $key => $value) {
        if (trim($value)) {
            list($uid, $password, $nick, $power, $email, $grade, $class) = explode("	", trim($value));
            if (user::queryUserAdmin($uid)) {
                view::message("用户$uid 已存在！", "用户已存在");
                continue;
            }
            $power = 1 * ($power);
            $nuser = $emptycfg;
            $nuser['uid'] = $uid;
            $nuser['password'] = md5($password);
            $nuser['power'] = $power;
            $nuser['ban'] = 0;
            $nuser['email'] = $email;
            $nuser['nick'] = $nick;
            $nuser['grade'] = $grade;
            $nuser['class'] = $class;
            $nuser['regtime'] = time();
            $nuser['type'] = "bzr";
            if (user::saveuserprofie($uid, $nuser, 1)) {
                $cnt++;
            }
        }
    }
    view::message("成功导入：" . $cnt . "个用户", "导入完成");
}
view::header("批量创建用户"); ?>
<div class="container">
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="post">
                        <p>数据顺序为：用户名 密码 显示名称 管理员 邮箱 级部 班级</p>
                        <p class="text-danger">请勿包含表头，空格为EXCEL使用的分隔符<code>" "</code>，非普通空格，每行一个用户</p>
                        <p class="text-danger">
                            管理员列 1->普通用户 2->班主任 3->管理员
                        </p>
                        <p class="text-danger">请勿从此处导入学生账号！</p>
                        <textarea class="form-control" placeholder="黏贴元数据" name="orgidata"></textarea>
                        <input type="submit" class="btn btn-success" value="确定">
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php view::foot(); ?>