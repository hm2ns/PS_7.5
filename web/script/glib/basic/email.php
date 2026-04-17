<?php
$GLOBALS['EMAILCFG'] = DB::getdata("sys/emailCfg");
foreach ($GLOBALS['EMAILCFG']['errcodes'] as $key => $value) {
    //转大写
    $key = strtoupper($key);
    $value = strtoupper($value);
    $GLOBALS['EMAILCFG']['codes'][$value] = $key;
}
class EM
{
    static public function get($id)
    {
        //仅允许字母数组和横杠
        $id = preg_replace("/[^a-zA-Z0-9\-]/", "", $id);
        return DB::getdata("emails/", $id);
    }
    static public function getAll()
    {
        $data = DB::scanName("emails/");
        if (!is_array($data)) $data = array();
        return $data;
    }
    static public function put($id, $data)
    {
        //仅允许字母数组和横杠
        $id = preg_replace("/[^a-zA-Z0-9\-]/", "", $id);
        return DB::putdata("emails/$id",$data);
    }
    static public function request($uri, $jsondata = [])
    {
        $url = $GLOBALS['EMAILCFG']['emserver'] . "/" . $uri;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsondata));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($jsondata))
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    static public function ERRCODE($code)
    {
        if (isset($GLOBALS['EMAILCFG']['errcodes'][$code])) {
            return strtoupper($GLOBALS['EMAILCFG']['errcodes'][$code]);
        }
        return $code;
    }

    static public function ERRCODECHI($code)
    {
        if (isset($GLOBALS['EMAILCFG']['errcodes_CHI'][$code])) {
            return ($GLOBALS['EMAILCFG']['errcodes_CHI'][$code]);
        }
        return $code;
    }

    static public function send($to, $subject, $conntent)
    {
        if (!is_array($to)) {
            $to = [$to];
        }
        if (empty($to) || empty($subject) || empty($conntent)) {
            return false;
        }
        $data = [
            "to" => $to,
            "subject" => "PeerSupport-".$subject,
            "content" => $conntent
        ];
        $res =  self::request("add", $data);
        if (isset($res['data'])&&isset($res['data']['task_id'])) {
            $recdata = [
                "task_id" => $res['data']['task_id'],
                "to" => $to,
                "subject" => $subject,
                "content" => $conntent,
                "status" => "queued"
            ];
            self::put($res['data']['task_id'], $recdata);
        }
        return $res;
    }

    static public function getTaskInfo($id){
        $res = self::request("task/$id");
        return $res;
    }

    static public function getServerStatus(){
        $res = self::request("status");
        return $res;
    }

    static public function getCfg()
    {
        return $GLOBALS['EMAILCFG'];
    }

    static public function setCfg($cfg)
    {
        if(empty($cfg)||empty($cfg['emserver'])||empty($cfg['errcodes'])){
            return false;
        }
        $GLOBALS['EMAILCFG'] = $cfg;
        return DB::putdata("sys/emailCfg", $cfg);
    }

    static public function sendToLevel($level,$subject,$conntent){
        $users = self::getCfg()['receivers'][$level] ?? [];
        if(empty($users)){
            return false;
        }
        return self::send($users,$subject,$conntent);
    }

    static public function gen($header,$content,$uri=""){
        return <<<HTML
<div class="md">
    <h3>{$header}</h3>
    <p>{$content}</p>
    <a href="https://peersupport.zsvstudio.top/{$uri}" class="btn">前往查看</a>
</div>
<style>
    .md {
        box-sizing: border-box;
        margin-top: 1.5rem;
        padding: 3rem;
        border-radius: var(5px);
        background: #fafafa;
        color: #000;
    }
    .btn{
        display: inline-block;
        padding: 0.5rem 1rem;
        border-radius: 5px;
        background: rgb(166, 164, 255);
        color: #fff;
    }
</style>
HTML;
    }
}
