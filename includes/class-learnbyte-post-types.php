<?php
if (!defined('ABSPATH')) exit;
class LearnByte_Post_Types { public static function init(){ add_action('init',[__CLASS__,'register']); } public static function register(){ register_post_type('lb_blank_template',['labels'=>['name'=>'LearnByte Templates'],'public'=>false,'show_ui'=>false]); }}
