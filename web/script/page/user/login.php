<?php
if ($_POST['id']) {
    $uid = addslashes($_POST['id']);
    $password = $_POST['password'];
    $logintry = user::login($uid, $password);
    if ($logintry) {
        jsjump($_SERVER['REQUEST_URI']);
        exit;
    } else {
        view::alert("密码或学号错误，请重新输入", "danger", 10000, "alert-danger");
    }
}
view::header("登录", 3);
?>
</div>
<div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
        <div class="content-wrapper d-flex align-items-stretch auth auth-img-bg">
            <div class="row flex-grow">
                <div class="col-lg-6 d-flex align-items-center justify-content-center">
                    <div class="auth-form-transparent text-left p-3">
                        <div class="brand-logo">
                            <img src="<?= $GLOBALS["logo_long"] ?>" alt="logo">
                        </div>
                        <h4>欢迎回来！</h4>
                        <h6 class="font-weight-light">欢迎登录<?= $GLOBALS["titleSuffix"] ?>！</h6>
                        <form class="pt-3" method="post">
                            <div class="form-group">
                                <label for="usInputEmail">用户名</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-person text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="text" class="form-control form-control-lg border-left-0" id="usInputEmail" name="id" placeholder="Username">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="usInputPassword">密码</label>
                                <div class="input-group">
                                    <div class="input-group-prepend bg-transparent">
                                        <span class="input-group-text bg-transparent border-right-0">
                                            <i class="bi bi-lock text-primary"></i>
                                        </span>
                                    </div>
                                    <input type="password" class="form-control form-control-lg border-left-0" id="usInputPassword" name="password" placeholder="Password">
                                </div>
                            </div>
                            <div class="my-2 d-flex justify-content-between align-items-center">
                                <a href="/forget" class="auth-link text-black">忘记密码</a>
                            </div>
                            <div class="my-3">
                                <button class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn">登录</button>
                            </div>
                            <div class="text-center mt-4 font-weight-light">
                                还没有账号? <a href="/register" class="text-primary">去注册</a>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6 login-half-bg d-flex flex-row">
                    <p class="text-white font-weight-medium text-center flex-grow align-self-end">Copyright &copy; 2025 All rights reserved.</p>
                </div>
            </div>
        </div>
        <!-- content-wrapper ends -->
    </div>
    <!-- page-body-wrapper ends -->
</div>
<?php view::import(); ?>