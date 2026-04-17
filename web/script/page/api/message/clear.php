<?php
foreach($notifis as $notifi){
    notification::deleteNotification(user::read()["name"],$notifi['id']);
}
echo "ok";