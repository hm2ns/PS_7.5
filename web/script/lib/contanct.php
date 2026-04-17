<?php
/**
 * 托管站内用户之间通信
 */
class contanct{
    public static function get($id){
        return DB::getData("datas/$id","message"); 
    }

    public static function set($id,$data){
        return DB::putData("datas/$id",$data,"message"); 
    }

}