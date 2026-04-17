<?php
setcookie("ps_login_name", "", time() - 3600 * 48, "/");
setcookie("ps_login_pas", "", time() - 3600 * 48, "/");
user::change_intval("llt", 1, 1);
jsjump("?");
header('Location: /login');
