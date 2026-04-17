<?php
if ($_POST['id']) {
    $uid = $_POST['id'];
    if (!preg_match('/^[0-9]{8}$/', $_POST['id'])&&!preg_match('/^GJ[0-9]{6}$/', $_POST['id'])) {
        view::alert("学号格式错误", "danger", 10000, "alert-danger");
    } else {
        $uid = addslashes($uid);
        $name = htmlspecialchars(addslashes($_POST['name']));
        if (empty($name) || empty($_POST['password'])) {
            view::alert("请填写姓名和密码", "danger", 10000, "alert-danger");
        } elseif (user::queryUserAdmin($uid)) {
            view::alert("此用户已存在", "danger", 10000, "alert-danger");
        } elseif (student::getNameById($uid) !== $name) {
            view::alert("学号与姓名不匹配", "danger", 10000, "alert-danger");
        } else {
            if($_POST['password']!==$_POST['password2']){
                view::alert("两次密码不一致", "danger", 10000, "alert-danger");
            }
            //判断密码是否符合：6-16位，字母数字+任意符号
            else if (preg_match('/^[a-zA-Z0-9!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]{6,16}$/', $_POST['password'])) {
                $xh = intval($uid);
                $password = $_POST['password'];
                $name = $_POST['name'];
                $thiscfg = $emptycfg;
                $thiscfg['nick'] = $name;
                $thiscfg['name'] = $name;
                $thiscfg['xh'] = $xh;
                $thiscfg['ban'] = 0;
                $thiscfg['password'] = md5($password);
                $thiscfg['regtime'] = time();
                $thiscfg['type']="student";
                $thiscfg['grade']=substr($xh,0,4);
                $thiscfg['class']=substr($xh,4,2);
                DB::putdata("user/$xh", $thiscfg, "main");
                if (user::login($xh, $password)) {
                    jsjump("/change");
                } else {
                    view::alert("登录失败，系统错误", "danger", 10000, "alert-danger");
                }
            } else {
                view::alert("密码强度过低", "danger", 10000, "alert-danger");
            }
        }
    }
}
view::header("注册", 3);
?>

<div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
        <div class="content-wrapper d-flex align-items-stretch auth auth-img-bg">
            <div class="row flex-grow">
                <div class="col-lg-6 d-flex align-items-center justify-content-center">
                    <div class="auth-form-transparent text-left p-3">
                        <div class="brand-logo">
                            <img src="<?= $GLOBALS["logo_long"] ?>" alt="logo">
                        </div>
                        <h4>初来乍到</h4>
                        <h6 class="font-weight-light">加入我们今天! 它只拿走几步</h6>
                        <form class="pt-3" method="post">
                            <div class="form-group">
                                <label>学号</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-person-badge text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="text" required class="form-control form-control-lg border-left-0" name="id" placeholder="学号" value="<?= $uid?:""?>">
                                </div>
                                <label class="text-danger">注册后将作为账号,格式为 级部+班级内学号 如 20250101</label>
                            </div>
                            <div class="form-group">
                                <label>姓名</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-person-lines-fill text-primary"></i>
                                        </span>
                                    </div>
                                    <input required type="text" class="form-control form-control-lg border-left-0" name="name" placeholder="姓名" value="<?= $name?:""?>"> 
                                </div>
                            </div>
                            <div class="form-group">
                                <label>密码</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="password" required name="password" class="form-control form-control-lg border-left-0" id="exampleInputPassword" placeholder="设置密码" value="<?=($_POST['password']?:"")?>">
                                </div>
                                <label class="text-secondary">建议您使用6~16位，字母、数字、符号的组合</label>
                            </div>
                            <div class="form-group">
                                <label>确认密码</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="password" required name="password2" class="form-control form-control-lg border-left-0" id="exampleInputPassword" placeholder="确认密码" value="<?=($_POST['password2']?:"")?>">
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <label class="formgroup px-4 text-muted">
                                        <input required type="checkbox" name="agree" value="1" class="form-check-input">
                                        我同意<a href="/agreement" target="_blank">用户协议</a>
                                    </label>
                                </div>
                            </div>
                            <div class="mt-3">
                                <?= buttons::single("注册", "", "info", "", [], "submit") ?>
                            </div>
                            <div class="text-center mt-4 font-weight-light">
                                已经有账号了? <a href="/login" class="text-primary">去登录</a>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6 register-half-bg d-flex flex-row">
                    <p class="text-white font-weight-medium text-center flex-grow align-self-end">Copyright &copy; 2025 All rights reserved.</p>
                </div>
            </div>
        </div>
        <!-- content-wrapper ends -->
    </div>
    <!-- page-body-wrapper ends -->
</div>
<?php view::import(); ?>