<?php
//$glopath = "../../../global/";
global $glopath;
$glopath = "";
Router::login("/", "index");
Router::login("index", "index");

Router::any("agreement", "/service/agr");
Router::any("contanct","service/contanct");

Router::guest("login", $glopath."user/login");
Router::guest("register", $glopath."user/register");
Router::guest("forget", $glopath."user/forget");
Router::guest("logout", $glopath."user/login");
Router::guest("profile", $glopath."user/login");

Router::login("login", $glopath."user/profile");
Router::login("change", $glopath."user/change");
Router::login("profile", $glopath."user/profile");
Router::login("profile/safety", $glopath."user/safety");
Router::login("visituser", $glopath."user/vis");
Router::login("logout", $glopath."user/logout");

Router::login("api/message/clear","api/message/clear");
Router::login("api/message/readall", "api/message/readall");

Router::login("search","search");

Router::login("clubs","club/index");
Router::any("club/<clubid>/info", "club/info/common");
Router::any("club/<clubid>/code", "club/info/code");
Router::any("club/<clubid>/course", "club/info/course");
Router::login("club/<clubid>/join", "club/join");
Router::login("club/<clubid>/myapply", "club/info/myapply");
Router::login("myclub", "club/myclub");

Router::login("api/clubAuth/<type>","api/clubauth/auth_type");

Router::login("activities","activity/index");
Router::login("activity/<activityid>","activity/activity");
Router::login("activity/<activityid>/edit", "activity/edit");
Router::login("activity_drafts", "activity/drafts");

Router::login("com","com/index");
Router::login("com/<category>","com/index");
Router::login("article/<articleid>","com/article");
Router::login("article/<articleid>/edit", "com/editarticle");
Router::login("article/<articleid>/new", "com/editarticle"); //any="new"

Router::guest("article/<articleid>", "com/article_onlyview");


Router::login("club/<clubid>/basic_admin", "club/manage/basic_admin");
Router::login("club/<clubid>/member_admin", "club/manage/memberview");
Router::login("club/<clubid>/code_admin", "club/manage/code");
Router::login("club/<clubid>/course_admin", "club/manage/course");
Router::login("club/<clubid>/auth_admin", "club/manage/auth");
Router::login("club/<clubid>/application_admin", "club/manage/application");
Router::login("club/<clubid>/review", "club/manage/review");

Router::admin("user_manage", $glopath."admin/user/manage");
Router::admin("user_edit", $glopath."admin/user/edit");
Router::admin("user_cr_rm", $glopath."admin/user/crm");
Router::admin("user_import", $glopath."admin/user/create");

Router::admin("root/club_manage", "admin/club/index");
Router::admin("root/club_import", "admin/club/import");
Router::admin("root/club_export", "admin/club/export");
Router::admin("root/club_export_class", "admin/club/export_class");

Router::admin("root/activitiesmanage", $glopath."admin/activity/index");

Router::admin("root/status", $glopath."admin/datastatus");