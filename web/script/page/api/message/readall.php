<?php
foreach($notifis as $notifi){
    notification::markAsRead(user::read()["name"],$notifi['id']);
}
echo "ok";