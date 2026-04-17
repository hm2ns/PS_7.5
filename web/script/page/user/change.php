<?php
if ($_POST['nick']) {
    // 修复后的代码
    $userAbout = $_POST['about'];
    if (mb_strlen($userAbout, 'UTF-8') > 100) {
        $userAbout = mb_substr($userAbout, 0, 100, 'UTF-8');
    }
    user::change("about", htmlspecialchars($userAbout));

    $userSex = $_POST['sex'];
    $userSex = mb_substr($userSex, 0, 6, 'UTF-8');
    user::change("sex", htmlspecialchars($userSex));

    $userNick = $_POST['nick'];
    if (mb_strlen($userNick, 'UTF-8') > 10) {
        $userNick = mb_substr($userNick, 0, 10, 'UTF-8');
        view::alert("昵称不能超过10个字符,已为您自动截取");
    }
    user::change("nick", htmlspecialchars($userNick));
    if ($_POST['password']) {
        user::change("password", md5($_POST['password']));
    }
    if ($_POST['email']) {
        $email = htmlspecialchars($_POST['email']);
        if ($email != user::read()['profile']['email']) {
            $email_array = explode("@", $email);
            $email_provider = $email_array[1] ?: "";
            $acceptedEm = ["163.com", "126.com", "139.com", "qq.com", "foxmail.com", "outlook.com", "gmail.com"];
            if (in_array($email_provider, $acceptedEm)) {
                user::change("email", $email);
            } else {
                view::alert("邮箱格式错误,且仅支持" . implode(",", $acceptedEm) . "邮箱");
            }
        }
    }
    user::saveuserchange();
    view::alert("修改成功");
}
?>
<?php view::header("修改用户信息"); ?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">账号</label>
                        <input type="text" readonly class="form-control" value="<?= user::read()['name'] ?>">
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">昵称</label>
                        <input type="text" class="form-control" id="username" required name="nick" maxlength="10" value="<?= user::read()['profile']['nick'] ?>" aria-describedby="usernameHelp">
                        <div id="usernameHelp" class="form-text">输入昵称</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">性别</label>
                        <input type="text" class="form-control" require name="sex" maxlength="6" value="<?= user::read()['profile']['sex'] ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">邮箱</label>
                        <input type="email" class="form-control" name="email" value="<?= user::read()['profile']['email'] ?>">
                        <div class="form-text">用于发送通知，同步头像等</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">个人介绍</label>
                        <textarea class="form-control" placeholder="介绍一下自己吧" maxlength="100" name="about"><?= user::read()['profile']['about'] ?></textarea>
                        <div class="form-text">选填</div>
                    </div>
                    <button type="submit" class="btn btn-primary">确定</button>
                    <a href="/profile" class="btn btn-info">返回个人主页</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php view::foot(); ?>