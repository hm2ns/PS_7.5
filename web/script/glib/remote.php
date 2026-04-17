<?php
class remote
{
    public static function get($url, $args = [])
    {
        if (strpos($url, '?') === false) {
            $url .= "?";
        } else {
            $url .= "&";
        }
        foreach ($args as $k => $v) {
            if ($v === null) continue;
            $url .= "&$k=" . urlencode($v);
        }
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        $output = curl_exec($ch);
        curl_close($ch);
        return json_decode($output, true);
    }
    public static function post($url, $args = [])
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_POST, 1);
        //使用JSON格式传递参数
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($args));
        //设置请求头为application/json
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        $output = curl_exec($ch);
        curl_close($ch);
        return json_decode($output, true);
    }
}
