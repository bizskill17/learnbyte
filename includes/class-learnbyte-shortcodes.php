<?php
if (!defined('ABSPATH')) exit;
class LearnByte_Shortcodes {
    public static function init(){ foreach(['home','schools','feed','dashboard','courses','leaderboard','certificates'] as $s) add_shortcode('learnbyte_'.$s,[__CLASS__,$s]); }
    private static function get_school($sid=0){ global $wpdb; $t=LearnByte_DB::tables(); $sid=$sid?:absint($_GET['school_id']??0); return $sid?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['schools']} WHERE id=%d",$sid)):null; }
    private static function theme($s=null){
        $p=$s&&$s->primary_color?$s->primary_color:get_option('learnbyte_theme_primary','#6d5dfc');
        $s2=$s&&$s->secondary_color?$s->secondary_color:'#8b7cff'; $a=$s&&$s->accent_color?$s->accent_color:'#18b981';
        $b=$s&&$s->button_color?$s->button_color:$p; $h=$s&&$s->header_color?$s->header_color:'#ffffff';
        return '--lb-primary:'.esc_attr($p).';--lb-secondary:'.esc_attr($s2).';--lb-accent:'.esc_attr($a).';--lb-button:'.esc_attr($b).';--lb-header:'.esc_attr($h).';';
    }
    private static function plan_rank($plan){ $r=['free'=>0,'go'=>1,'plus'=>2,'pro'=>3]; return $r[strtolower((string)$plan)]??0; }
    private static function user_plan($sid){
        if(!is_user_logged_in()) return 'free';
        global $wpdb; $t=LearnByte_DB::tables();
        $row=$wpdb->get_row($wpdb->prepare("SELECT plan_name FROM {$t['memberships']} WHERE user_id=%d AND school_id=%d AND status='active' AND (expires_at IS NULL OR expires_at>=NOW())",get_current_user_id(),$sid));
        return $row&&$row->plan_name?strtolower($row->plan_name):'free';
    }
    private static function status_label($status){
        $map=['not_started'=>'Not Started','in_progress'=>'In Progress','assessment_pending'=>'Assessment Pending','completed'=>'Completed','passed'=>'Passed','retry_required'=>'Retry Required'];
        return $map[$status]??'Not Started';
    }
    private static function icon($name){ return '<span class="dashicons dashicons-'.esc_attr($name).'" aria-hidden="true"></span>'; }
    private static function header($school=null,$active=''){
        $sid=$school?absint($school->id):0; $q=$sid?'?school_id='.$sid:'';
        $logo=$school&&$school->logo_id?wp_get_attachment_image($school->logo_id,'thumbnail',false,['class'=>'lb-brand-logo']):'<span class="lb-brand-glyph">LB</span>';
        $links=[
          'feed'=>['Learning Feed','rss',site_url('/learnbyte-feed/'.$q)],
          'courses'=>['Learning Paths','welcome-learn-more',site_url('/learnbyte-courses/'.$q)],
          'dashboard'=>['My Skills','chart-bar',site_url('/learnbyte-dashboard/'.$q)],
          'leaderboard'=>['Leaderboard','awards',site_url('/learnbyte-leaderboard/'.$q)],
          'certificates'=>['Certificates','media-document',site_url('/learnbyte-certificates/'.$q)],
        ];
        $html='<header class="lb-header"><a class="lb-brand" href="'.esc_url(site_url('/learnbyte-schools')).'">'.$logo.'<span><b>'.esc_html($school?$school->name:'LearnByte').'</b><small>'.($school?'Powered by LearnByte':'A BizSkill Product').'</small></span></a><button class="lb-menu-toggle" type="button" aria-label="Toggle navigation">'.self::icon('menu').'</button><nav class="lb-topnav">';
        foreach($links as $k=>$v) $html.='<a class="'.($active===$k?'active':'').'" href="'.esc_url($v[2]).'">'.self::icon($v[1]).'<span>'.esc_html($v[0]).'</span></a>';
        $html.='</nav><div class="lb-account">'.(is_user_logged_in()?'<a href="'.esc_url(wp_logout_url(home_url())).'">'.self::icon('exit').' Log out</a>':'<a class="lb-btn" href="'.esc_url(wp_login_url()).'">Log in</a>').'</div></header>';
        if($school&&$school->banner_id){ $url=wp_get_attachment_image_url($school->banner_id,'full'); $html.='<div class="lb-banner" style="background-image:url('.esc_url($url).')"><div><h1>'.esc_html($school->name).'</h1><p>'.esc_html($school->description).'</p></div></div>'; }
        return $html;
    }
    private static function wrap($html,$school=null,$active=''){ return '<div class="lb-app" style="'.self::theme($school).'"><div class="lb-shell">'.self::header($school,$active).'<div class="lb-page">'.$html.'</div></div></div>'; }
    public static function home(){ return self::wrap('<section class="lb-hero"><div><span class="lb-pill">A BizSkill Product</span><h1>Learn. Test. Grow.<br>One Byte at a Time.</h1><p>A feed-first micro-learning platform for organizations and schools.</p><div class="lb-hero-actions"><a class="lb-btn" href="'.esc_url(site_url('/learnbyte-schools')).'">Explore Schools</a></div></div></section>'); }
    public static function schools(){ global $wpdb; $t=LearnByte_DB::tables(); $rows=$wpdb->get_results("SELECT * FROM {$t['schools']} WHERE visibility='public' ORDER BY id DESC"); $o='<div class="lb-page-head"><div><span class="lb-eyebrow">Discover</span><h2>Schools</h2><p>Choose a school and start learning.</p></div></div><div class="lb-grid">'; foreach($rows as $r){$logo=$r->logo_id?wp_get_attachment_image($r->logo_id,'medium'):'';$o.='<a class="lb-card lb-school-card" style="'.self::theme($r).'" href="'.esc_url(site_url('/learnbyte-feed/?school_id='.$r->id)).'">'.$logo.'<div class="lb-school-color"></div><h3>'.esc_html($r->name).'</h3><p>'.esc_html($r->description).'</p><strong>Open Learning Feed '.self::icon('arrow-right-alt').'</strong></a>'; } return self::wrap($o.'</div>'); }
    private static function skill_html($sid){ if(!is_user_logged_in()) return '<div class="lb-sidecard"><h3>Your progress starts here</h3><p>Log in to save scores and certificates.</p><a class="lb-btn lb-btn-block" href="'.esc_url(wp_login_url()).'">Log in</a></div>'; global $wpdb;$t=LearnByte_DB::tables();$rows=$wpdb->get_results($wpdb->prepare("SELECT category,score_sum,max_sum FROM {$t['scores']} WHERE user_id=%d AND school_id=%d ORDER BY category LIMIT 6",get_current_user_id(),$sid));$h='<div class="lb-sidecard"><h3>My Skills</h3>';if(!$rows)return $h.'<p class="lb-muted">Complete a Quick Check to build your skill profile.</p></div>';foreach($rows as $r){$pct=$r->max_sum?round($r->score_sum/$r->max_sum*100):0;$h.='<div class="lb-skill"><div><span>'.esc_html($r->category).'</span><b>'.$pct.'%</b></div><div class="lb-progress"><i style="width:'.$pct.'%"></i></div></div>'; }return $h.'</div>'; }
    public static function feed(){
        global $wpdb; $t=LearnByte_DB::tables(); $sid=absint($_GET['school_id']??1); $school=self::get_school($sid);
        if(!$school) return self::wrap('<div class="lb-empty"><h2>School not found</h2></div>');
        $bytes=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$t['bytes']} WHERE school_id=%d AND (status='published' OR status='' OR status IS NULL) ORDER BY created_at DESC,id DESC LIMIT 30",$sid));
        $uid=get_current_user_id(); $user_plan=self::user_plan($sid);
        $o='<div class="lb-layout"><main><div class="lb-feed-head"><div><span class="lb-eyebrow">Learning Feed</span><h2>Latest Learning Bytes</h2><p>Read or listen, then take the Knowledge Check.</p></div></div>';
        if(!$bytes) $o.='<div class="lb-empty"><h3>No Learning Bytes yet</h3></div>';
        foreach($bytes as $b){
            $cats=$wpdb->get_col($wpdb->prepare("SELECT category FROM {$t['byte_cats']} WHERE byte_id=%d",$b->id));
            $author=$b->created_by?get_userdata($b->created_by):null;
            $required=strtolower($b->plan_required?:'free');
            $locked=self::plan_rank($user_plan)<self::plan_rank($required) || (!is_user_logged_in() && !in_array($b->visibility,['public','free'],true));
            $progress=$uid?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['progress']} WHERE user_id=%d AND byte_id=%d",$uid,$b->id)):null;
            $status=$progress&&$progress->status?$progress->status:'not_started';
            $latest=$uid?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['attempts']} WHERE user_id=%d AND byte_id=%d ORDER BY id DESC LIMIT 1",$uid,$b->id)):null;
            $plain=trim(wp_strip_all_tags($b->content)); $is_long=strlen($plain)>650;
            $o.='<article class="lb-byte '.($locked?'is-locked ':'').'status-'.esc_attr($status).'" data-byte="'.esc_attr($b->id).'">';
            $o.='<div class="lb-byte-top"><div class="lb-avatar">'.esc_html(strtoupper(substr($author?$author->display_name:$school->name,0,1))).'</div><div class="lb-author"><b>'.esc_html($author?$author->display_name:$school->name).'</b><span>'.esc_html($school->name).' · '.esc_html(date_i18n('d/m/y',strtotime($b->created_at))).' · '.absint($b->read_minutes).' min · '.absint($b->questions_count).' questions</span></div><span class="lb-plan-badge">'.esc_html(ucfirst($required)).'</span></div>';
            $o.='<div class="lb-status-row"><span class="lb-status lb-status-'.esc_attr($status).'">'.self::icon($status==='passed'?'yes-alt':($status==='retry_required'?'update':'clock')).'<span>'.esc_html(self::status_label($status)).'</span></span>';
            if($latest){$pct=$latest->max_score?round($latest->score/$latest->max_score*100):0;$o.='<span class="lb-result-summary">Latest result: '.esc_html($pct).'%</span>';}
            $o.='</div><h3>'.esc_html($b->title).'</h3>';
            if($locked){
                $preview=wp_trim_words($plain,45,'…');
                $o.='<div class="lb-content lb-locked-preview"><p>'.esc_html($preview).'</p><div class="lb-lock-message">'.self::icon('lock').'<strong>'.esc_html(ucfirst($required)).' plan required</strong><span>Upgrade or log in to read the full Learning Byte and take its Knowledge Check.</span></div></div>';
            } else {
                $o.='<div class="lb-content'.($is_long?' lb-collapsible is-collapsed':'').'">'.wpautop(wp_kses_post($b->content)).'</div>';
                if($is_long) $o.='<button class="lb-read-more" type="button" data-byte="'.esc_attr($b->id).'">'.self::icon('arrow-down-alt2').' Read More</button>';
            }
            $o.='<div class="lb-tags">'; foreach($cats as $c) $o.='<span>'.esc_html($c).'</span>'; $o.='</div><div class="lb-actions">';
            if(!$locked){
                $o.='<button class="lb-listen" type="button">'.self::icon('controls-play').' Listen</button><button class="lb-pause" type="button">'.self::icon('controls-pause').' <span>Pause</span></button><button class="lb-stop" type="button">'.self::icon('controls-skipback').' Stop</button><select class="lb-speed" aria-label="Audio speed"><option value=".75">0.75x</option><option value="1" selected>1x</option><option value="1.25">1.25x</option><option value="1.5">1.5x</option></select>';
                if(in_array($status,['in_progress','assessment_pending','retry_required'],true)) $o.='<button class="lb-continue" data-byte="'.esc_attr($b->id).'">'.self::icon('controls-forward').' Continue</button>';
                $o.='<button class="lb-check" data-byte="'.esc_attr($b->id).'">'.self::icon('yes-alt').' Take Knowledge Check</button>';
                if($latest) $o.='<button class="lb-view-result" data-byte="'.esc_attr($b->id).'" data-score="'.esc_attr($latest->score).'" data-max="'.esc_attr($latest->max_score).'" data-passed="'.esc_attr($latest->passed).'">'.self::icon('visibility').' View Result</button>';
            } else {
                $url=is_user_logged_in()?site_url('/learnbyte-courses/?school_id='.$sid):wp_login_url(get_permalink());
                $o.='<a class="lb-btn" href="'.esc_url($url).'">'.self::icon('lock').' Unlock '.esc_html(ucfirst($required)).'</a>';
            }
            $o.='<button class="lb-save" data-byte="'.esc_attr($b->id).'">'.self::icon('bookmark').' Save for Later</button></div><div class="lb-quiz" id="lb-quiz-'.esc_attr($b->id).'"></div></article>';
        }
        $o.='</main><aside class="lb-right">'.self::skill_html($sid).'<div class="lb-sidecard"><h3>Daily Goal</h3><p>Complete 3 Learning Bytes today.</p><div class="lb-progress"><i style="width:0%"></i></div></div></aside></div>';
        return self::wrap($o,$school,'feed');
    }
    public static function dashboard(){ $s=self::get_school(); return self::wrap('<div class="lb-page-head"><div><span class="lb-eyebrow">Learner</span><h2>My Skills</h2><p>Your category-wise performance and progress.</p></div></div><div class="lb-grid"><div class="lb-card"><h3>Continue Learning</h3><p>Your incomplete Learning Bytes appear here.</p></div><div class="lb-card"><h3>Skill Scores</h3><p>Scores update after every Quick Check.</p></div><div class="lb-card"><h3>Saved Bytes</h3><p>Your saved Learning Bytes appear here.</p></div></div>',$s,'dashboard'); }
    public static function courses(){ global $wpdb;$t=LearnByte_DB::tables();$s=self::get_school();$sid=$s?$s->id:0;$rows=$sid?$wpdb->get_results($wpdb->prepare("SELECT * FROM {$t['courses']} WHERE school_id=%d ORDER BY id DESC",$sid)):[];$o='<div class="lb-page-head"><div><span class="lb-eyebrow">Courses</span><h2>Learning Paths</h2><p>Ordered collections of Learning Bytes.</p></div></div><div class="lb-grid">';if(!$rows)$o.='<div class="lb-empty"><h3>No learning paths yet</h3></div>';foreach($rows as $r)$o.='<div class="lb-card"><span class="lb-plan-badge">'.esc_html(ucfirst($r->plan_required)).'</span><h3>'.esc_html($r->title).'</h3><p>'.esc_html($r->description).'</p></div>';return self::wrap($o.'</div>',$s,'courses'); }
    public static function leaderboard(){ $s=self::get_school();return self::wrap('<div class="lb-page-head"><div><span class="lb-eyebrow">Performance</span><h2>Leaderboard</h2><p>Rankings based on verified Quick Check performance.</p></div></div><div class="lb-card"><p>Leaderboard data will appear after attempts.</p></div>',$s,'leaderboard'); }
    public static function certificates(){ $s=self::get_school();return self::wrap('<div class="lb-page-head"><div><span class="lb-eyebrow">Achievement</span><h2>Certificates</h2><p>Your course-completion certificates.</p></div></div><div class="lb-card"><p>No certificates issued yet.</p></div>',$s,'certificates'); }
}
