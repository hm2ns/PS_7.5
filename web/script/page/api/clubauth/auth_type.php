<?php
$selfCache = queryStuCahe(user::read()['name']);
$type = Router::pathParam("type");
$ans = [];
foreach ($selfCache["data"]['clubs'] as $club) {
    $tauth = clubMixedData::getAuth($club['clubid']);
    if ($type=="all" || $club['level'] >= $tauth[$type]) {
        $ans[] = club::getInfo($club['clubid'], 0);
    }
}
echo json_encode($ans,JSON_PRETTY_PRINT);