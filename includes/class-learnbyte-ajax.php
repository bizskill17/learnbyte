<?php
if (!defined('ABSPATH')) exit;
class LearnByte_Ajax {
    public static function init(){
        add_action('wp_ajax_learnbyte_get_quiz',[__CLASS__,'get_quiz']);
        add_action('wp_ajax_nopriv_learnbyte_get_quiz',[__CLASS__,'get_quiz']);
        add_action('wp_ajax_learnbyte_submit_quiz',[__CLASS__,'submit_quiz']);
        add_action('wp_ajax_learnbyte_update_progress',[__CLASS__,'update_progress']);
    }
    private static function plan_rank($plan){ $r=['free'=>0,'go'=>1,'plus'=>2,'pro'=>3]; return $r[strtolower((string)$plan)]??0; }
    private static function can_access_byte($bid){
        global $wpdb; $t=LearnByte_DB::tables();
        $byte=$wpdb->get_row($wpdb->prepare("SELECT school_id,visibility,plan_required FROM {$t['bytes']} WHERE id=%d AND (status='published' OR status='' OR status IS NULL)",$bid));
        if(!$byte) return false;
        if(!is_user_logged_in()) return in_array($byte->visibility,['public','free'],true) && self::plan_rank($byte->plan_required)<=0;
        $membership=$wpdb->get_row($wpdb->prepare("SELECT plan_name FROM {$t['memberships']} WHERE user_id=%d AND school_id=%d AND status='active' AND (expires_at IS NULL OR expires_at>=NOW())",get_current_user_id(),$byte->school_id));
        $user_plan=$membership&&$membership->plan_name?$membership->plan_name:'free';
        return self::plan_rank($user_plan)>=self::plan_rank($byte->plan_required);
    }
    private static function upsert_progress($uid,$bid,$status,$extra=[]){
        global $wpdb; $t=LearnByte_DB::tables();
        $allowed=['not_started','in_progress','assessment_pending','completed','passed','retry_required'];
        if(!in_array($status,$allowed,true)) $status='in_progress';
        $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['progress']} WHERE user_id=%d AND byte_id=%d",$uid,$bid));
        $data=array_merge(['status'=>$status,'updated_at'=>current_time('mysql')],$extra);
        if($row){ $wpdb->update($t['progress'],$data,['id'=>$row->id]); }
        else { $data['user_id']=$uid; $data['byte_id']=$bid; $wpdb->insert($t['progress'],$data); }
    }
    static function update_progress(){
        check_ajax_referer('learnbyte_nonce','nonce');
        if(!is_user_logged_in()) wp_send_json_success(['guest'=>true]);
        $bid=absint($_POST['byte_id']??0); $event=sanitize_key($_POST['event']??'read');
        if(!$bid) wp_send_json_error(['message'=>'Invalid Learning Byte.']);
        $status=$event==='assessment'?'assessment_pending':'in_progress';
        $extra=[];
        if($event==='audio') $extra['audio_started_at']=current_time('mysql');
        elseif($event==='assessment') $extra['assessment_started_at']=current_time('mysql');
        else $extra['reading_started_at']=current_time('mysql');
        self::upsert_progress(get_current_user_id(),$bid,$status,$extra);
        wp_send_json_success(['status'=>$status]);
    }
    static function get_quiz(){
        check_ajax_referer('learnbyte_nonce','nonce'); global $wpdb; $t=LearnByte_DB::tables();
        $bid=absint($_POST['byte_id']??0);
        if(!self::can_access_byte($bid)) wp_send_json_error(['message'=>'This Learning Byte requires a higher plan.']);
        if(is_user_logged_in()) self::upsert_progress(get_current_user_id(),$bid,'assessment_pending',['assessment_started_at'=>current_time('mysql')]);
        $qs=$wpdb->get_results($wpdb->prepare("SELECT id,question,type,options FROM {$t['questions']} WHERE byte_id=%d ORDER BY sort_order,id",$bid));
        if(!$qs){
            wp_send_json_error(['message'=>'No Knowledge Check has been added to this Learning Byte. Edit the Learning Byte and add a question with at least two options.']);
        }
        $out=[];
        foreach($qs as $q){
            $options=json_decode((string)$q->options,true);
            if(!is_array($options) || count($options)<2) continue;
            $out[]=['id'=>(int)$q->id,'question'=>(string)$q->question,'type'=>(string)$q->type,'options'=>array_values($options)];
        }
        if(!$out) wp_send_json_error(['message'=>'The Knowledge Check has no valid answer options. Edit this Learning Byte and save at least two options.']);
        wp_send_json_success($out);
    }
    static function submit_quiz(){
        check_ajax_referer('learnbyte_nonce','nonce');
        if(!is_user_logged_in()) wp_send_json_error(['message'=>'Please log in to submit your Knowledge Check.','login'=>wp_login_url()]);
        global $wpdb; $t=LearnByte_DB::tables(); $bid=absint($_POST['byte_id']??0);
        if(!self::can_access_byte($bid)) wp_send_json_error(['message'=>'This Learning Byte requires a higher plan.']);
        $answers=json_decode(wp_unslash($_POST['answers']??'{}'),true); if(!is_array($answers)) $answers=[];
        $qs=$wpdb->get_results($wpdb->prepare("SELECT * FROM {$t['questions']} WHERE byte_id=%d",$bid));
        $score=0;$max=0;
        foreach($qs as $q){
            $points = max(1, floatval($q->points));
            $max += $points;

            $decoded_correct = json_decode((string)$q->correct, true);
            $corr = is_array($decoded_correct) ? array_values(array_unique(array_map('intval', $decoded_correct))) : [];
            $ans  = isset($answers[$q->id]) && is_array($answers[$q->id])
                ? array_values(array_unique(array_map('intval', $answers[$q->id])))
                : [];

            sort($corr, SORT_NUMERIC);
            sort($ans, SORT_NUMERIC);

            // Never award marks when the saved correct answer is missing/invalid,
            // or when the learner has not selected an answer.
            if (!empty($corr) && !empty($ans) && $corr === $ans) {
                $score += $points;
            }
        }
        $passed=($max>0 && ($score/$max)>=0.8)?1:0; $uid=get_current_user_id();
        $prev=$wpdb->get_row($wpdb->prepare("SELECT best_score,best_max_score,passed,completed_at FROM {$t['progress']} WHERE user_id=%d AND byte_id=%d",$uid,$bid));
        $prev_score=$prev?floatval($prev->best_score):0; $prev_max=$prev?floatval($prev->best_max_score):0;
        $wpdb->insert($t['attempts'],['user_id'=>$uid,'byte_id'=>$bid,'score'=>$score,'max_score'=>$max,'passed'=>$passed,'answers'=>wp_json_encode($answers)]);
        $attempt_id=(int)$wpdb->insert_id;
        $is_best=($max>0 && ($prev_max<=0 || ($score/$max)>($prev_score/$prev_max)));
        $best_score=$is_best?$score:$prev_score; $best_max=$is_best?$max:$prev_max;
        $overall_passed=$passed || ($prev && (int)$prev->passed===1);
        $status=$overall_passed?'passed':'retry_required';
        $completed_at=$overall_passed?(($prev&&$prev->completed_at)?$prev->completed_at:current_time('mysql')):null;
        self::upsert_progress($uid,$bid,$status,['last_attempt_id'=>$attempt_id,'best_score'=>$best_score,'best_max_score'=>$best_max,'passed'=>$overall_passed?1:0,'completed_at'=>$completed_at]);
        $byte=$wpdb->get_row($wpdb->prepare("SELECT school_id FROM {$t['bytes']} WHERE id=%d",$bid));
        if($byte && $is_best){
            $cats=$wpdb->get_results($wpdb->prepare("SELECT category,weight FROM {$t['byte_cats']} WHERE byte_id=%d",$bid));
            foreach($cats as $c){
                $weight=floatval($c->weight)/100; $delta_score=($score-$prev_score)*$weight; $delta_max=($max-$prev_max)*$weight;
                $wpdb->query($wpdb->prepare("INSERT INTO {$t['scores']} (user_id,school_id,category,score_sum,max_sum,updated_at) VALUES (%d,%d,%s,%f,%f,NOW()) ON DUPLICATE KEY UPDATE score_sum=GREATEST(0,score_sum+VALUES(score_sum)),max_sum=GREATEST(0,max_sum+VALUES(max_sum)),updated_at=NOW()",$uid,$byte->school_id,$c->category,$delta_score,$delta_max));
            }
        }
        // `passed` must describe THIS attempt. `overall_passed` only preserves
        // previously earned completion in the learner's progress record.
        wp_send_json_success([
            'score'          => $score,
            'max'            => $max,
            'passed'         => $passed ? 1 : 0,
            'overall_passed' => $overall_passed ? 1 : 0,
            'percent'        => $max ? round(($score / $max) * 100) : 0,
            'status'         => $passed ? 'passed' : 'retry_required',
            'progress_status'=> $status,
            'attempt_id'     => $attempt_id,
        ]);
    }
}
