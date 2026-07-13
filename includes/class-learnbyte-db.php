<?php
if (!defined('ABSPATH')) exit;
class LearnByte_DB {
    public static function tables(){ global $wpdb; return [
        'orgs'=>$wpdb->prefix.'learnbyte_orgs','schools'=>$wpdb->prefix.'learnbyte_schools','bytes'=>$wpdb->prefix.'learnbyte_bytes','byte_cats'=>$wpdb->prefix.'learnbyte_byte_cats','questions'=>$wpdb->prefix.'learnbyte_questions_v2','legacy_questions'=>$wpdb->prefix.'learnbyte_questions','attempts'=>$wpdb->prefix.'learnbyte_attempts','progress'=>$wpdb->prefix.'learnbyte_progress','courses'=>$wpdb->prefix.'learnbyte_courses','course_items'=>$wpdb->prefix.'learnbyte_course_items','scores'=>$wpdb->prefix.'learnbyte_scores','certs'=>$wpdb->prefix.'learnbyte_certificates','memberships'=>$wpdb->prefix.'learnbyte_memberships'
    ];}
    /** Return the existing columns for a LearnByte table. */
    public static function columns($table){
        global $wpdb;
        $rows = $wpdb->get_results("SHOW COLUMNS FROM `{$table}`");
        $out = [];
        foreach ((array) $rows as $row) {
            if (!empty($row->Field)) $out[$row->Field] = $row;
        }
        return $out;
    }

    /**
     * Build an insert payload containing only columns that actually exist.
     * This keeps older installations usable while dbDelta completes upgrades.
     */
    public static function compatible_insert($table, array $data){
        global $wpdb;
        $columns = self::columns($table);
        if (!$columns) return false;
        $payload = [];
        foreach ($data as $key => $value) {
            if (isset($columns[$key])) $payload[$key] = $value;
        }
        if (!$payload) return false;
        return $wpdb->insert($table, $payload);
    }

    public static function repair_legacy_bytes(){
        global $wpdb; $t=self::tables();
        $columns = self::columns($t['bytes']);
        if (!$columns) return;
        $first_school = absint($wpdb->get_var("SELECT id FROM {$t['schools']} ORDER BY id ASC LIMIT 1"));
        if ($first_school && isset($columns['school_id'])) {
            $wpdb->query($wpdb->prepare("UPDATE {$t['bytes']} SET school_id=%d WHERE school_id IS NULL OR school_id=0", $first_school));
        }
        if (isset($columns['status'])) $wpdb->query("UPDATE {$t['bytes']} SET status='published' WHERE status IS NULL OR status='' ");
        if (isset($columns['plan_required'])) $wpdb->query("UPDATE {$t['bytes']} SET plan_required='free' WHERE plan_required IS NULL OR plan_required='' ");
        if (isset($columns['visibility'])) $wpdb->query("UPDATE {$t['bytes']} SET visibility='public' WHERE visibility IS NULL OR visibility='' OR visibility='free' ");
        if (isset($columns['read_minutes'])) $wpdb->query("UPDATE {$t['bytes']} SET read_minutes=2 WHERE read_minutes IS NULL OR read_minutes<1");
        if (isset($columns['questions_count'])) {
            $wpdb->query("UPDATE {$t['bytes']} b SET questions_count=(SELECT COUNT(*) FROM {$t['questions']} q WHERE q.byte_id=b.id)");
        }
    }

    /** Migrate usable questions from the legacy table into the canonical v2 table. */
    public static function migrate_legacy_questions(){
        global $wpdb; $t=self::tables();
        if ($t['legacy_questions'] === $t['questions']) return;
        $legacy_cols=self::columns($t['legacy_questions']);
        $new_cols=self::columns($t['questions']);
        if (!$legacy_cols || !$new_cols) return;
        $rows=$wpdb->get_results("SELECT * FROM `{$t['legacy_questions']}` ORDER BY id ASC");
        foreach((array)$rows as $row){
            $byte_id=absint($row->byte_id ?? 0); if(!$byte_id) continue;
            $exists=$wpdb->get_var($wpdb->prepare("SELECT id FROM {$t['questions']} WHERE byte_id=%d LIMIT 1",$byte_id));
            if($exists) continue;
            $question=''; foreach(['question','question_text','title'] as $k){ if(isset($row->$k) && trim((string)$row->$k)!==''){ $question=(string)$row->$k; break; } }
            if($question==='') continue;
            $options=[]; foreach(['options','options_json','answer_options','answers'] as $k){
                if(!isset($row->$k) || $row->$k==='') continue;
                $decoded=json_decode((string)$row->$k,true);
                if(is_array($decoded)){$options=array_values($decoded);break;}
                $parts=array_values(array_filter(array_map('trim',preg_split('/\r?\n|\|/',(string)$row->$k))));
                if($parts){$options=$parts;break;}
            }
            $correct=[0]; foreach(['correct','correct_answer','correct_index'] as $k){
                if(!isset($row->$k) || $row->$k==='') continue;
                $decoded=json_decode((string)$row->$k,true);
                if(is_array($decoded)){$correct=array_map('intval',$decoded);break;}
                if(is_numeric($row->$k)){$correct=[intval($row->$k)];break;}
            }
            self::compatible_insert($t['questions'],[
                'byte_id'=>$byte_id,'question'=>$question,'type'=>sanitize_key($row->type ?? 'single') ?: 'single',
                'options'=>wp_json_encode($options),'correct'=>wp_json_encode($correct),'points'=>absint($row->points ?? 1) ?: 1,
                'sort_order'=>absint($row->sort_order ?? 0)
            ]);
        }
    }

    public static function create_tables(){
        global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php'; $t=self::tables(); $cc=$wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$t['orgs']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,name VARCHAR(190) NOT NULL,logo_id BIGINT UNSIGNED NULL,primary_color VARCHAR(20) DEFAULT '#6d5dfc',secondary_color VARCHAR(20) DEFAULT '#8b7cff',accent_color VARCHAR(20) DEFAULT '#18b981',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id)) $cc;");
        dbDelta("CREATE TABLE {$t['schools']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,org_id BIGINT UNSIGNED NOT NULL DEFAULT 1,name VARCHAR(190) NOT NULL,description TEXT NULL,logo_id BIGINT UNSIGNED NULL,banner_id BIGINT UNSIGNED NULL,primary_color VARCHAR(20) DEFAULT '#6d5dfc',secondary_color VARCHAR(20) DEFAULT '#8b7cff',accent_color VARCHAR(20) DEFAULT '#18b981',button_color VARCHAR(20) DEFAULT '#6d5dfc',header_color VARCHAR(20) DEFAULT '#ffffff',visibility VARCHAR(30) DEFAULT 'public',created_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY org_id(org_id)) $cc;");
        dbDelta("CREATE TABLE {$t['bytes']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,school_id BIGINT UNSIGNED NOT NULL DEFAULT 1,title VARCHAR(255) NOT NULL,content LONGTEXT NOT NULL,visibility VARCHAR(30) DEFAULT 'free',plan_required VARCHAR(30) DEFAULT 'free',status VARCHAR(30) DEFAULT 'published',difficulty VARCHAR(30) DEFAULT 'easy',read_minutes INT DEFAULT 2,questions_count INT DEFAULT 0,created_by BIGINT UNSIGNED NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY school_id(school_id),KEY visibility(visibility),KEY status(status)) $cc;");
        dbDelta("CREATE TABLE {$t['byte_cats']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,byte_id BIGINT UNSIGNED NOT NULL,category VARCHAR(120) NOT NULL,weight DECIMAL(5,2) DEFAULT 100.00,PRIMARY KEY(id),KEY byte_id(byte_id),KEY category(category)) $cc;");
        dbDelta("CREATE TABLE {$t['questions']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,byte_id BIGINT UNSIGNED NOT NULL,question TEXT NOT NULL,type VARCHAR(40) DEFAULT 'single',options LONGTEXT NULL,correct LONGTEXT NULL,points INT DEFAULT 1,sort_order INT DEFAULT 0,PRIMARY KEY(id),KEY byte_id(byte_id)) $cc;");
        dbDelta("CREATE TABLE {$t['attempts']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NOT NULL,byte_id BIGINT UNSIGNED NOT NULL,score DECIMAL(8,2) DEFAULT 0,max_score DECIMAL(8,2) DEFAULT 0,passed TINYINT(1) DEFAULT 0,answers LONGTEXT NULL,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY user_byte(user_id,byte_id)) $cc;");
        dbDelta("CREATE TABLE {$t['progress']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NOT NULL,byte_id BIGINT UNSIGNED NOT NULL,status VARCHAR(40) DEFAULT 'not_started',reading_started_at DATETIME NULL,audio_started_at DATETIME NULL,assessment_started_at DATETIME NULL,last_attempt_id BIGINT UNSIGNED NULL,best_score DECIMAL(8,2) DEFAULT 0,best_max_score DECIMAL(8,2) DEFAULT 0,passed TINYINT(1) DEFAULT 0,completed_at DATETIME NULL,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY user_byte(user_id,byte_id),KEY status(status)) $cc;");
        dbDelta("CREATE TABLE {$t['scores']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NOT NULL,school_id BIGINT UNSIGNED NOT NULL,category VARCHAR(120) NOT NULL,score_sum DECIMAL(10,2) DEFAULT 0,max_sum DECIMAL(10,2) DEFAULT 0,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY user_cat(user_id,school_id,category)) $cc;");
        dbDelta("CREATE TABLE {$t['courses']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,school_id BIGINT UNSIGNED NOT NULL,title VARCHAR(255) NOT NULL,description TEXT NULL,plan_required VARCHAR(30) DEFAULT 'free',status VARCHAR(30) DEFAULT 'published',certificate_enabled TINYINT(1) DEFAULT 1,pass_percent INT DEFAULT 80,created_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY school_id(school_id)) $cc;");
        dbDelta("CREATE TABLE {$t['course_items']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,course_id BIGINT UNSIGNED NOT NULL,byte_id BIGINT UNSIGNED NOT NULL,sort_order INT DEFAULT 0,PRIMARY KEY(id),KEY course_id(course_id),UNIQUE KEY course_byte(course_id,byte_id)) $cc;");
        dbDelta("CREATE TABLE {$t['certs']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NOT NULL,course_id BIGINT UNSIGNED NOT NULL,cert_no VARCHAR(100) NOT NULL,verification_code VARCHAR(100) NOT NULL,status VARCHAR(30) DEFAULT 'valid',issued_at DATETIME DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY verify(verification_code)) $cc;");
        dbDelta("CREATE TABLE {$t['memberships']} (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id BIGINT UNSIGNED NOT NULL,school_id BIGINT UNSIGNED NOT NULL,plan_name VARCHAR(30) DEFAULT 'free',status VARCHAR(30) DEFAULT 'active',starts_at DATETIME DEFAULT CURRENT_TIMESTAMP,expires_at DATETIME NULL,PRIMARY KEY(id),UNIQUE KEY user_school(user_id,school_id)) $cc;");
        self::migrate_legacy_questions();
        if(!$wpdb->get_var("SELECT id FROM {$t['orgs']} LIMIT 1")) $wpdb->insert($t['orgs'],['name'=>'BizSkill']);
        if(!$wpdb->get_var("SELECT id FROM {$t['schools']} LIMIT 1")) $wpdb->insert($t['schools'],['org_id'=>1,'name'=>'AI School','description'=>'Bite-sized practical AI lessons.']);
    }
}
