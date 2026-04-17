<?php
if ($_POST['password']) {
    user::change("password", md5($_POST['password']));
    user::saveuserchange();
    view::alert("修改成功");
}
view::header("账户安全");
$userconfig = user::read()['profile'];
?>
<div class="">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8 grid-margin stretch-card">
            <div class="card">
                <div class="card-body descriptionbody">
                    <div class="header">
                        <div class="image">
                            <img src="<?= user::uhead($userconfig) ?>" class="img-fluid rounded-circle" alt="">
                        </div>
                        <div class="username">
                            <span class="desc"><?= $userconfig['nick'] ?></span>
                            <span class="sub-desc">账号 <?= htmlspecialchars(user::read()['name']) ?></span>
                        </div>
                    </div>
                    <hr>
                    <form method="POST" class="mb-3">
                        <h4>修改密码</h4>
                        <div class="mb-3 input-group p-2">
                            <input type="password" required class="form-control" id="password" name="password" placeholder="新密码">
                            <button type="submit" class="btn btn-sm btn-primary">确定</button>
                        </div>
                    </form>
                    <div class="mb-3">
                        <h4>最近登录活动</h4>
                        <div class="p-2 table-responsive">
                            <?php
                            $data = [
                                ["时间","IP","UA"]
                            ];
                            $hist = $userconfig['loginhistory'];
                            $hist = array_reverse($hist);
                            for($i=0;$i<count($hist)&&$i<=50;$i++){
                                $ua = parseUserAgent($hist[$i]['useragent']);
                                $data[] = [
                                    date("Y-m-d H:i:s",$hist[$i]['time']),
                                    $hist[$i]['ip'],
                                    $ua['device_type']." ".$ua['browser']." ". $ua['os'],
                                ];
                            }
                            tables::super($data,["hover","striped"],[],[],5,1,1,0);
                            ?>
                        </div>
                    </div>
                    <div class="buttons">
                        <button onclick='location.href="/profile"' class="btn btn-icon btn-inverse-info" data-bs-toggle="tooltip" data-bs-placement="bottom" title="返回个人主页"><?= view::icon('person-lines-fill') ?></button>
                        <button onclick='location.href="/logout"' class="btn btn-icon btn-inverse-danger" data-bs-toggle="tooltip" data-bs-placement="bottom" title="退出登录"><?= view::icon('box-arrow-right') ?></button>
                        <button onclick='location.href="/change"' class="btn btn-icon btn-inverse-primary" data-bs-toggle="tooltip" data-bs-placement="bottom" title="修改个人信息"><?= view::icon('pencil-fill') ?></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php view::foot(); ?>