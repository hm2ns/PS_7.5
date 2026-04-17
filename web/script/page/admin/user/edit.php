<?php view::header("编辑用户"); ?>
<?php function back()
{
    global $cuser, $cuid;
    user::saveuserprofie($cuid, $cuser);
    jsjump("/user_manage");
}
if ($_GET['uid']) {
    $cuid = htmlspecialchars($_GET['uid']);
    $cuser = user::queryUserAdmin($_GET['uid']);
    if (empty($cuser)) {
        alert("ERROR:UID");
        jsjump("/user_manage");
        die();
    }
    if ($_POST) {
        $cuser['about'] = $_POST['about'];
        $cuser['nick'] = $_POST['nick'];
        $cuser['tag'] = $_POST['tag'];
        $cuser['rating'] = floatval($_POST['rating']);
        $cuser['toggle'] = intval($_POST['toggle']);
        $cuser['confirm'] = $_POST['confirm'];
        $cuser['style'] = $_POST['style'];
        $cuser['vip'] = intval($_POST['vip']);
        if ($_POST['password']) {
            $cuser['password'] = md5($_POST['password']);
        }
        $cuser['email'] = $_POST['email'];
        back();
    }
}

?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <div class="py-3">
                    <img src="<?= user::uhead($cuser) ?>" style="height: 100px;width: 100px;" class="rounded-circle mx-auto">
                </div>
                <form method="post">
                    <div class="mb-3">
                        <label for="nick" class="form-label">账号</label>
                        <input type="text" class="form-control" readonly value="<?= $cuid ?>">
                    </div>
                    <div class="mb-3">
                        <label for="nick" class="form-label">昵称</label>
                        <input type="text" class="form-control" id="nick" name="nick" value="<?= htmlspecialchars($cuser['nick']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="rating" class="form-label">RATING</label>
                        <input type="number" class="form-control" id="rating" name="rating" value="<?= htmlspecialchars($cuser['rating']) ?>">
                    </div>
                    <div class="mb-3"> 
                        <label for="toggle" class="form-label">钩子</label>
                        <input type="number" class="form-control" id="toggle" max="3" min=0 step="1" name="toggle" value="<?= htmlspecialchars($cuser['toggle']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="tag" class="form-label">标签</label>
                        <input type="text" class="form-control" id="tag" name="tag" value="<?= htmlspecialchars($cuser['tag']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="confirm" class="form-label">认证 personal/business</label>
                        <input type="text" class="form-control" id="confirm" name="confirm" value="<?= htmlspecialchars($cuser['confirm']) ?>">
                    </div>
                    <div class="mb-3"> 
                        <label for="style" class="form-label">样式 bili/&lt;others&gt;</label>
                        <input type="text" class="form-control" id="style" name="style" value="<?= htmlspecialchars($cuser['style']) ?>">
                    </div>
                    <div class="mb-3"> 
                        <label for="vip" class="form-label">VIP</label>
                        <input type="number" min=0 max=2 class="form-control" id="vip" name="vip" value="<?= htmlspecialchars($cuser['vip']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">邮箱</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($cuser['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="about" class="form-label">关于我</label>
                        <textarea class="form-control" id="about" name="about"><?= htmlspecialchars($cuser['about']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">密码:<?php echo $cuser['password']; ?></label>
                        <input type="text" class="form-control" id="password" name="password" value="">
                    </div>
                    <button type="submit" class="btn btn-primary">保存更改</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php view::foot(); ?>