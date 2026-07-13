<?php
if (!defined('ABSPATH')) exit;
class LearnByte_Admin {
    public static function init(){
        add_action('admin_menu',[__CLASS__,'menu']);
        add_action('admin_post_learnbyte_save_settings',[__CLASS__,'save_settings']);
        add_action('admin_post_learnbyte_add_byte',[__CLASS__,'add_byte']);
        add_action('admin_post_learnbyte_update_byte',[__CLASS__,'update_byte']);
        add_action('admin_post_learnbyte_save_school',[__CLASS__,'save_school']);
        add_action('admin_notices',[__CLASS__,'admin_notices']);
    }
    static function admin_notices(){
        if (!current_user_can('manage_options')) return;
        if (!empty($_GET['created'])) echo '<div class="notice notice-success is-dismissible"><p>Learning Byte created successfully.</p></div>';
        if (!empty($_GET['updated'])) echo '<div class="notice notice-success is-dismissible"><p>Learning Byte updated successfully.</p></div>';
        $upgrade_error = get_option('learnbyte_last_upgrade_error', '');
        if ($upgrade_error) {
            delete_option('learnbyte_last_upgrade_error');
            echo '<div class="notice notice-warning is-dismissible"><p><strong>LearnByte upgrade notice:</strong> '.esc_html($upgrade_error).'</p></div>';
        }
        $key='learnbyte_admin_error_'.get_current_user_id();
        $msg=get_transient($key);
        if ($msg) { delete_transient($key); echo '<div class="notice notice-error is-dismissible"><p>'.esc_html($msg).'</p></div>'; }
    }

    static function menu(){
        add_menu_page('LearnByte','LearnByte','manage_options','learnbyte',[__CLASS__,'dashboard'],'dashicons-welcome-learn-more',28);
        add_submenu_page('learnbyte','Learning Bytes','Learning Bytes','manage_options','learnbyte-bytes',[__CLASS__,'bytes_page']);
        add_submenu_page('learnbyte','Add Learning Byte','Add Learning Byte','manage_options','learnbyte-add-byte',[__CLASS__,'add_byte_page']);
        add_submenu_page('learnbyte','Schools','Schools','manage_options','learnbyte-schools-admin',[__CLASS__,'schools_page']);
        add_submenu_page('learnbyte','Settings','Settings','manage_options','learnbyte-settings',[__CLASS__,'settings']);
    }
    static function dashboard(){
        global $wpdb; $t=LearnByte_DB::tables();
        $counts=['Schools'=>$wpdb->get_var("SELECT COUNT(*) FROM {$t['schools']}"),'Learning Bytes'=>$wpdb->get_var("SELECT COUNT(*) FROM {$t['bytes']}"),'Courses'=>$wpdb->get_var("SELECT COUNT(*) FROM {$t['courses']}"),'Attempts'=>$wpdb->get_var("SELECT COUNT(*) FROM {$t['attempts']}")];
        echo '<div class="wrap lb-admin"><h1>LearnByte</h1><p class="lb-admin-sub">Feed-first micro-learning platform by BizSkill.</p><div class="lb-stat-grid">';
        foreach($counts as $k=>$v) echo '<div class="lb-stat"><span>'.esc_html($k).'</span><b>'.esc_html($v).'</b></div>';
        echo '</div><div class="lb-admin-grid"><div class="lb-admin-card"><h2>Version 1 Core</h2><ul><li>Organizations and school-wise branding</li><li>Twitter-style Learning Feed without likes or comments</li><li>Browser Listen Mode</li><li>Auto-checked Quick Checks</li><li>Category-based skill scores</li><li>Courses and certificates foundation</li></ul></div><div class="lb-admin-card"><h2>Frontend Shortcodes</h2><code>[learnbyte_home]</code><br><code>[learnbyte_schools]</code><br><code>[learnbyte_feed]</code><br><code>[learnbyte_dashboard]</code><br><code>[learnbyte_courses]</code></div></div></div>';
    }
    static function bytes_page(){
        global $wpdb; $t=LearnByte_DB::tables();
        $school=absint($_GET['school_id']??0); $status=sanitize_key($_GET['status']??'');
        $where=['1=1']; if($school) $where[]=$wpdb->prepare('b.school_id=%d',$school); if($status) $where[]=$wpdb->prepare('b.status=%s',$status);
        $rows=$wpdb->get_results("SELECT b.*,s.name school_name FROM {$t['bytes']} b LEFT JOIN {$t['schools']} s ON s.id=b.school_id WHERE ".implode(' AND ',$where)." ORDER BY b.id DESC LIMIT 200");
        $schools=$wpdb->get_results("SELECT id,name FROM {$t['schools']} ORDER BY name");
        echo '<div class="wrap lb-admin"><div class="lb-admin-title"><div><h1>Learning Bytes</h1><p>Showing '.count($rows).' records</p></div><a class="button button-primary" href="'.esc_url(admin_url('admin.php?page=learnbyte-add-byte')).'">Add Learning Byte</a></div><form class="lb-filter" method="get"><input type="hidden" name="page" value="learnbyte-bytes"><select name="school_id"><option value="">All Schools</option>';
        foreach($schools as $s) echo '<option value="'.esc_attr($s->id).'" '.selected($school,$s->id,false).'>'.esc_html($s->name).'</option>';
        echo '</select><select name="status"><option value="">All Statuses</option><option value="published" '.selected($status,'published',false).'>Published</option><option value="draft" '.selected($status,'draft',false).'>Draft</option></select><button class="button">Filter</button><a class="button" href="'.esc_url(admin_url('admin.php?page=learnbyte-bytes')).'">Reset Filters</a></form><div class="lb-table-wrap"><table class="widefat striped"><thead><tr><th>Sl.</th><th>Title</th><th>School</th><th>Plan</th><th>Status</th><th>Questions</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
        if(!$rows) echo '<tr><td colspan="8">No Learning Bytes found.</td></tr>';
        foreach($rows as $i=>$r) {
            $edit_url=admin_url('admin.php?page=learnbyte-add-byte&byte_id='.absint($r->id));
            echo '<tr><td>'.($i+1).'</td><td><strong>'.esc_html($r->title).'</strong><div class="row-actions"><span class="edit"><a href="'.esc_url($edit_url).'">Edit</a></span></div></td><td>'.esc_html($r->school_name).'</td><td><span class="lb-admin-badge">'.esc_html(ucfirst($r->plan_required)).'</span></td><td>'.esc_html(ucfirst($r->status)).'</td><td>'.esc_html($r->questions_count).'</td><td>'.esc_html(date_i18n('d/m/y',strtotime($r->created_at))).'</td><td><a class="button button-small" href="'.esc_url($edit_url).'">Edit</a></td></tr>';
        }
        echo '</tbody></table></div></div>';
    }
    static function settings(){ ?>
        <div class="wrap lb-admin"><h1>LearnByte Settings</h1><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="learnbyte_save_settings"><?php wp_nonce_field('learnbyte_settings'); ?><div class="lb-admin-card"><table class="form-table"><tr><th>Default Primary Colour</th><td><input name="primary" type="color" value="<?php echo esc_attr(get_option('learnbyte_theme_primary','#6d5dfc')); ?>"></td></tr><tr><th>GitHub Repository</th><td><input name="repo" class="regular-text" placeholder="username/repository" value="<?php echo esc_attr(get_option('learnbyte_github_repo','')); ?>"><p class="description">Example: pankaj/learnbyte</p></td></tr><tr><th>GitHub Token</th><td><input name="token" type="password" class="regular-text" value="<?php echo esc_attr(get_option('learnbyte_github_token','')); ?>"><p class="description">Required only for a private repository.</p></td></tr></table></div><?php submit_button(); ?></form><p><strong>Plugin Version:</strong> <?php echo esc_html(LEARNBYTE_VERSION); ?></p></div><?php
    }
    static function save_settings(){
        if(!current_user_can('manage_options')) wp_die('Access denied.'); check_admin_referer('learnbyte_settings');
        update_option('learnbyte_theme_primary',sanitize_hex_color($_POST['primary']??'')?:'#6d5dfc');
        update_option('learnbyte_github_repo',sanitize_text_field($_POST['repo']??''));
        update_option('learnbyte_github_token',sanitize_text_field($_POST['token']??''));
        wp_safe_redirect(admin_url('admin.php?page=learnbyte-settings&updated=1')); exit;
    }
    static function schools_page(){
        global $wpdb; $t=LearnByte_DB::tables(); $schools=$wpdb->get_results("SELECT * FROM {$t['schools']} ORDER BY name");
        echo '<div class="wrap lb-admin"><h1>Schools</h1><div class="lb-admin-grid"><div class="lb-admin-card"><h2>Add School</h2>'.self::school_form().'</div><div class="lb-admin-card"><h2>Existing Schools</h2><div class="lb-school-list">';
        foreach($schools as $s) echo '<div class="lb-school-row"><i style="background:'.esc_attr($s->primary_color).'"></i><div><b>'.esc_html($s->name).'</b><small>'.esc_html($s->description).'</small></div><span>'.esc_html(ucfirst($s->visibility)).'</span></div>';
        echo '</div></div></div></div>';
    }
    private static function school_form(){
        ob_start(); ?><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="learnbyte_save_school"><?php wp_nonce_field('learnbyte_save_school'); ?><p><label>School Name<br><input name="name" class="regular-text" required></label></p><p><label>Description<br><textarea name="description" class="large-text" rows="4"></textarea></label></p><div class="lb-color-row"><label>Primary<br><input type="color" name="primary_color" value="#6d5dfc"></label><label>Secondary<br><input type="color" name="secondary_color" value="#8b7cff"></label><label>Accent<br><input type="color" name="accent_color" value="#18b981"></label><label>Button<br><input type="color" name="button_color" value="#6d5dfc"></label><label>Header<br><input type="color" name="header_color" value="#ffffff"></label></div><div class="lb-media-row"><div><label>School Logo</label><input type="hidden" name="logo_id" class="lb-media-id"><button type="button" class="button lb-media-select">Select Logo</button><div class="lb-media-preview"></div></div><div><label>Banner Image</label><input type="hidden" name="banner_id" class="lb-media-id"><button type="button" class="button lb-media-select">Select Banner</button><div class="lb-media-preview"></div></div></div><p><label>Visibility<br><select name="visibility"><option value="public">Public</option><option value="private">Private</option></select></label></p><?php submit_button('Create School'); ?></form><?php return ob_get_clean();
    }
    static function save_school(){
        if(!current_user_can('manage_options')) wp_die('Access denied.'); check_admin_referer('learnbyte_save_school'); global $wpdb; $t=LearnByte_DB::tables();
        $wpdb->insert($t['schools'],['org_id'=>1,'name'=>sanitize_text_field($_POST['name']??''),'description'=>sanitize_textarea_field($_POST['description']??''),'primary_color'=>sanitize_hex_color($_POST['primary_color']??'')?:'#6d5dfc','secondary_color'=>sanitize_hex_color($_POST['secondary_color']??'')?:'#8b7cff','accent_color'=>sanitize_hex_color($_POST['accent_color']??'')?:'#18b981','button_color'=>sanitize_hex_color($_POST['button_color']??'')?:'#6d5dfc','header_color'=>sanitize_hex_color($_POST['header_color']??'')?:'#ffffff','logo_id'=>absint($_POST['logo_id']??0),'banner_id'=>absint($_POST['banner_id']??0),'visibility'=>in_array($_POST['visibility']??'public',['public','private'],true)?$_POST['visibility']:'public']);
        wp_safe_redirect(admin_url('admin.php?page=learnbyte-schools-admin&created=1')); exit;
    }
    static function add_byte_page(){
        global $wpdb; $t=LearnByte_DB::tables();
        $schools=$wpdb->get_results("SELECT * FROM {$t['schools']} ORDER BY name");
        $byte_id=absint($_GET['byte_id']??0);
        $byte=$byte_id?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['bytes']} WHERE id=%d",$byte_id)):null;
        if($byte_id && !$byte){ echo '<div class="wrap"><div class="notice notice-error"><p>Learning Byte not found.</p></div></div>'; return; }
        $cats=$byte?$wpdb->get_col($wpdb->prepare("SELECT category FROM {$t['byte_cats']} WHERE byte_id=%d ORDER BY id",$byte_id)):[];
        $q=$byte?$wpdb->get_row($wpdb->prepare("SELECT * FROM {$t['questions']} WHERE byte_id=%d ORDER BY sort_order,id LIMIT 1",$byte_id)):null;
        $opts=$q?(array)json_decode($q->options,true):[];
        $correct=$q?(array)json_decode($q->correct,true):[0];
        $correct_index=isset($correct[0])?absint($correct[0]):0;
        $is_edit=(bool)$byte;
        $title=$is_edit?'Edit Learning Byte':'Add Learning Byte';
        ?>
        <div class="wrap lb-admin"><div class="lb-admin-title"><h1><?php echo esc_html($title); ?></h1><?php if($is_edit): ?><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=learnbyte-bytes')); ?>">Back to Learning Bytes</a><?php endif; ?></div>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="<?php echo $is_edit?'learnbyte_update_byte':'learnbyte_add_byte'; ?>">
            <?php if($is_edit): ?><input type="hidden" name="byte_id" value="<?php echo esc_attr($byte_id); ?>"><?php endif; ?>
            <?php wp_nonce_field($is_edit?'learnbyte_update_byte':'learnbyte_add_byte'); ?>
            <div class="lb-admin-card"><table class="form-table">
                <tr><th>School</th><td><select name="school_id" required><?php foreach($schools as $s) echo '<option value="'.esc_attr($s->id).'" '.selected($byte?$byte->school_id:0,$s->id,false).'>'.esc_html($s->name).'</option>'; ?></select></td></tr>
                <tr><th>Title</th><td><input name="title" class="large-text" required value="<?php echo esc_attr($byte?$byte->title:''); ?>"></td></tr>
                <tr><th>Content</th><td><?php wp_editor($byte?$byte->content:'', 'learnbyte_content', ['textarea_name'=>'content','textarea_rows'=>10,'media_buttons'=>true]); ?></td></tr>
                <tr><th>Categories / Skills</th><td><input name="categories" class="large-text" value="<?php echo esc_attr(implode(', ',$cats)); ?>" placeholder="AI, NotebookLM, Productivity"><p class="description">Separate multiple categories with commas.</p></td></tr>
                <tr><th>Plan Required</th><td><select name="plan_required"><?php foreach(['free'=>'Free','go'=>'Go','plus'=>'Plus','pro'=>'Pro'] as $k=>$label) echo '<option value="'.$k.'" '.selected($byte?$byte->plan_required:'free',$k,false).'>'.$label.'</option>'; ?></select></td></tr>
                <tr><th>Status</th><td><select name="status"><option value="published" <?php selected($byte?$byte->status:'published','published'); ?>>Published</option><option value="draft" <?php selected($byte?$byte->status:'published','draft'); ?>>Draft</option></select></td></tr>
                <tr><th>Read Time</th><td><input type="number" min="1" name="read_minutes" value="<?php echo esc_attr($byte?max(1,(int)$byte->read_minutes):2); ?>"> minutes</td></tr>
            </table></div>
            <div class="lb-admin-card lb-assessment-editor"><h2>Knowledge Check</h2><p class="description">Add one auto-checked multiple-choice question for this Learning Byte.</p><table class="form-table">
                <tr><th>Question</th><td><input name="question" class="large-text" value="<?php echo esc_attr($q?$q->question:''); ?>" placeholder="Enter the question"></td></tr>
                <tr><th>Answer Options</th><td>
                    <?php for($i=0;$i<4;$i++): ?><div class="lb-option-row"><input type="radio" name="correct_index" value="<?php echo $i; ?>" <?php checked($correct_index,$i); ?> aria-label="Mark option <?php echo $i+1; ?> correct"><input name="options[]" class="regular-text" value="<?php echo esc_attr($opts[$i]??''); ?>" placeholder="Option <?php echo $i+1; ?>"><span>Correct</span></div><?php endfor; ?>
                    <p class="description">Enter at least two options and select the correct one.</p>
                </td></tr>
            </table></div>
            <?php submit_button($is_edit?'Update Learning Byte':'Create Learning Byte'); ?>
        </form></div><?php
    }

    private static function byte_payload(){
        global $wpdb; $t=LearnByte_DB::tables();
        $school_id=absint($_POST['school_id']??0) ?: absint($wpdb->get_var("SELECT id FROM {$t['schools']} ORDER BY id ASC LIMIT 1"));
        $title=sanitize_text_field(wp_unslash($_POST['title']??''));
        $content=wp_kses_post(wp_unslash($_POST['content']??''));
        $plan=sanitize_key(wp_unslash($_POST['plan_required']??'free'));
        if(!in_array($plan,['free','go','plus','pro'],true)) $plan='free';
        $status=sanitize_key(wp_unslash($_POST['status']??'published'));
        if(!in_array($status,['published','draft'],true)) $status='published';
        $visibility=$plan==='free'?'public':'members';
        $raw_options=(array)($_POST['options']??[]);
        $selected_original_index=absint($_POST['correct_index']??0);
        $options=[]; $correct_index=0; $new_index=0;
        foreach($raw_options as $original_index=>$option){
            $option=sanitize_text_field(wp_unslash($option));
            if($option==='') continue;
            if((int)$original_index===$selected_original_index) $correct_index=$new_index;
            $options[]=$option; $new_index++;
        }
        $question=trim(sanitize_text_field(wp_unslash($_POST['question']??'')));
        if($correct_index>=count($options)) $correct_index=0;
        $categories=array_values(array_unique(array_filter(array_map('trim',explode(',',sanitize_text_field(wp_unslash($_POST['categories']??'')))))));
        return compact('school_id','title','content','plan','status','visibility','options','question','correct_index','categories');
    }

    private static function save_related($bid,$data){
        global $wpdb; $t=LearnByte_DB::tables();
        $wpdb->delete($t['byte_cats'],['byte_id'=>$bid],['%d']);
        foreach($data['categories'] as $cat) $wpdb->insert($t['byte_cats'],['byte_id'=>$bid,'category'=>$cat,'weight'=>100],['%d','%s','%f']);

        $question_count=0;
        $has_any_quiz_input=($data['question']!=='' || count($data['options'])>0);
        if($has_any_quiz_input && ($data['question']==='' || count($data['options'])<2)){
            return new WP_Error('invalid_quiz','Knowledge Check requires a question and at least two answer options.');
        }

        if($has_any_quiz_input){
            $wpdb->delete($t['questions'],['byte_id'=>$bid],['%d']);
            $ok=$wpdb->insert($t['questions'],[
                'byte_id'=>$bid,'question'=>$data['question'],'type'=>'single','options'=>wp_json_encode(array_values($data['options'])),
                'correct'=>wp_json_encode([absint($data['correct_index'])]),'points'=>1,'sort_order'=>0
            ],['%d','%s','%s','%s','%s','%d','%d']);
            if($ok===false){
                return new WP_Error('quiz_save_failed','Knowledge Check could not be saved'.($wpdb->last_error?': '.$wpdb->last_error:'.'));
            }
            $question_count=1;
        } else {
            $wpdb->delete($t['questions'],['byte_id'=>$bid],['%d']);
        }
        $wpdb->update($t['bytes'],['questions_count'=>$question_count,'updated_at'=>current_time('mysql')],['id'=>$bid]);
        return $question_count;
    }

    static function add_byte(){
        if(!current_user_can('manage_options')) wp_die('Access denied.');
        check_admin_referer('learnbyte_add_byte'); global $wpdb; $t=LearnByte_DB::tables(); LearnByte_DB::create_tables();
        $d=self::byte_payload();
        if($d['title']===''){ set_transient('learnbyte_admin_error_'.get_current_user_id(),'Title is required.',180); wp_safe_redirect(admin_url('admin.php?page=learnbyte-add-byte')); exit; }
        $inserted=LearnByte_DB::compatible_insert($t['bytes'],[
            'school_id'=>$d['school_id'],'title'=>$d['title'],'content'=>$d['content'],'visibility'=>$d['visibility'],
            'plan_required'=>$d['plan'],'status'=>$d['status'],'difficulty'=>'easy','read_minutes'=>max(1,absint($_POST['read_minutes']??2)),
            'created_by'=>get_current_user_id(),'questions_count'=>0,'created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')
        ]);
        if($inserted===false || !$wpdb->insert_id){ $msg='Learning Byte could not be saved.'; if($wpdb->last_error)$msg.=' Database error: '.$wpdb->last_error; set_transient('learnbyte_admin_error_'.get_current_user_id(),$msg,180); wp_safe_redirect(admin_url('admin.php?page=learnbyte-add-byte')); exit; }
        $bid=absint($wpdb->insert_id); $related=self::save_related($bid,$d);
        if(is_wp_error($related)){
            $wpdb->delete($t['bytes'],['id'=>$bid],['%d']);
            set_transient('learnbyte_admin_error_'.get_current_user_id(),$related->get_error_message(),180);
            wp_safe_redirect(admin_url('admin.php?page=learnbyte-add-byte')); exit;
        }
        wp_safe_redirect(admin_url('admin.php?page=learnbyte-bytes&created=1')); exit;
    }

    static function update_byte(){
        if(!current_user_can('manage_options')) wp_die('Access denied.');
        check_admin_referer('learnbyte_update_byte'); global $wpdb; $t=LearnByte_DB::tables();
        $bid=absint($_POST['byte_id']??0); if(!$bid) wp_die('Invalid Learning Byte.');
        $d=self::byte_payload();
        $updated=$wpdb->update($t['bytes'],[
            'school_id'=>$d['school_id'],'title'=>$d['title'],'content'=>$d['content'],'visibility'=>$d['visibility'],
            'plan_required'=>$d['plan'],'status'=>$d['status'],'read_minutes'=>max(1,absint($_POST['read_minutes']??2)),'updated_at'=>current_time('mysql')
        ],['id'=>$bid]);
        if($updated===false){ $msg='Learning Byte could not be updated.'; if($wpdb->last_error)$msg.=' Database error: '.$wpdb->last_error; set_transient('learnbyte_admin_error_'.get_current_user_id(),$msg,180); wp_safe_redirect(admin_url('admin.php?page=learnbyte-add-byte&byte_id='.$bid)); exit; }
        $related=self::save_related($bid,$d);
        if(is_wp_error($related)){
            set_transient('learnbyte_admin_error_'.get_current_user_id(),$related->get_error_message(),180);
            wp_safe_redirect(admin_url('admin.php?page=learnbyte-add-byte&byte_id='.$bid)); exit;
        }
        wp_safe_redirect(admin_url('admin.php?page=learnbyte-bytes&updated=1')); exit;
    }

}
