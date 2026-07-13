<?php
if (!defined('ABSPATH')) exit;
class LearnByte_GitHub_Updater {
    static $file;
    public static function init($file){ self::$file=$file; add_filter('pre_set_site_transient_update_plugins',[__CLASS__,'check']); add_filter('plugins_api',[__CLASS__,'info'],10,3); }
    static function repo(){ return trim((string) get_option('learnbyte_github_repo','')); }
    static function token(){ return trim((string) get_option('learnbyte_github_token','')); }
    static function slug(){ return dirname(plugin_basename(self::$file)); }
    static function request($url){
        $args=['headers'=>[
            'Accept'=>'application/vnd.github+json',
            'User-Agent'=>'LearnByte/'.LEARNBYTE_VERSION,
        ],'timeout'=>15];
        if(self::token()) $args['headers']['Authorization']='Bearer '.self::token();
        $r=wp_remote_get($url,$args);
        if(is_wp_error($r)) return null;
        $code=(int) wp_remote_retrieve_response_code($r);
        if($code < 200 || $code >= 300) return null;
        $body=wp_remote_retrieve_body($r);
        if($body === '') return null;
        return json_decode($body);
    }
    static function latest_release(){
        $repo=self::repo();
        if(!$repo) return null;
        return self::request('https://api.github.com/repos/'.$repo.'/releases/latest');
    }
    static function release_package($release){
        if(empty($release->assets) || !is_array($release->assets)) return '';
        $preferred='learnbyte.zip';
        foreach($release->assets as $asset){
            $name=strtolower((string) ($asset->name ?? ''));
            if($name === $preferred && !empty($asset->browser_download_url)) return (string) $asset->browser_download_url;
        }
        foreach($release->assets as $asset){
            $name=strtolower((string) ($asset->name ?? ''));
            if($name && substr($name,-4) === '.zip' && strpos($name,'learnbyte') !== false && !empty($asset->browser_download_url)) {
                return (string) $asset->browser_download_url;
            }
        }
        return '';
    }
    static function release_info($release){
        if(!$release || empty($release->tag_name)) return null;
        $version=ltrim((string) $release->tag_name,'v');
        if($version === '') return null;
        $package=self::release_package($release);
        return (object) [
            'name'=>'LearnByte',
            'slug'=>self::slug(),
            'plugin'=>plugin_basename(self::$file),
            'version'=>$version,
            'new_version'=>$version,
            'url'=>(string) ($release->html_url ?? ''),
            'package'=>$package,
            'author'=>'BizSkill',
            'homepage'=>(string) ($release->html_url ?? ''),
            'requires'=>'6.2',
            'requires_php'=>'7.4',
            'tested'=>'6.8',
            'last_updated'=>!empty($release->published_at) ? gmdate('Y-m-d', strtotime((string) $release->published_at)) : '',
            'sections'=>[
                'description'=>'Feed-first bite-sized learning platform by BizSkill.',
                'changelog'=>wp_kses_post(wpautop((string) ($release->body ?? 'Release notes not provided.'))),
            ],
        ];
    }
    public static function check($transient){
        if(empty($transient->checked)) return $transient;
        $info=self::release_info(self::latest_release());
        if(!$info) return $transient;
        if(version_compare($info->new_version, LEARNBYTE_VERSION, '>')){
            $transient->response[$info->plugin]=$info;
        }
        return $transient;
    }
    public static function info($res,$action,$args){
        if($action !== 'plugin_information' || empty($args->slug) || $args->slug !== self::slug()) return $res;
        $info=self::release_info(self::latest_release());
        return $info ?: $res;
    }
}
