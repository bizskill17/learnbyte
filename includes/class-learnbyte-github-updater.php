<?php
if (!defined('ABSPATH')) exit;
class LearnByte_GitHub_Updater {
    static $file;
    public static function init($file){ self::$file=$file; add_filter('pre_set_site_transient_update_plugins',[__CLASS__,'check']); add_filter('plugins_api',[__CLASS__,'info'],10,3); }
    static function repo(){ return trim(get_option('learnbyte_github_repo','')); }
    static function token(){ return trim(get_option('learnbyte_github_token','')); }
    static function request($url){ $args=['headers'=>['Accept'=>'application/vnd.github+json']]; if(self::token()) $args['headers']['Authorization']='Bearer '.self::token(); $r=wp_remote_get($url,$args); if(is_wp_error($r)) return null; return json_decode(wp_remote_retrieve_body($r)); }
    public static function check($transient){ if(empty($transient->checked)) return $transient; $repo=self::repo(); if(!$repo) return $transient; $rel=self::request('https://api.github.com/repos/'.$repo.'/releases/latest'); if(!$rel || empty($rel->tag_name)) return $transient; $new=ltrim($rel->tag_name,'v'); if(version_compare($new, LEARNBYTE_VERSION, '>')){ $slug=plugin_basename(self::$file); $obj=(object)['slug'=>'learnbyte','plugin'=>$slug,'new_version'=>$new,'url'=>$rel->html_url??'','package'=>$rel->zipball_url]; $transient->response[$slug]=$obj; } return $transient; }
    public static function info($res,$action,$args){ return $res; }
}
