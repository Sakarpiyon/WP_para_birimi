<?php
namespace ArslanCurrencyManager;

final class Plugin {
    private static ?self $instance=null;
    public static function instance(): self { return self::$instance ??= new self(); }

    public function boot(): void {
        Rates::instance()->register();
        Products::instance()->register();
        Admin::instance()->register();
        add_action('acm_scheduled_refresh',array($this,'scheduled_refresh'),10,2);
        add_action('acm_reprice_currency',array(Products::instance(),'reprice_currency'),10,2);
        add_action('action_scheduler_ensure_recurring_actions',array($this,'ensure_schedule'));
        add_action('init',array($this,'ensure_schedule'),20);
    }

    public function ensure_schedule(): void {
        if((int)get_option('acm_schedule_version',0)<3){
            wp_clear_scheduled_hook('acm_refresh_rates');
            wp_clear_scheduled_hook('acm_scheduled_refresh');
            if(function_exists('as_unschedule_all_actions'))as_unschedule_all_actions('acm_refresh_rates',array(),'arslan-currency');
            if(function_exists('as_unschedule_all_actions'))as_unschedule_all_actions('acm_scheduled_refresh',null,'arslan-currency');
            update_option('acm_schedule_version',3,false);
        }
        if(function_exists('as_has_scheduled_action')&&function_exists('as_schedule_recurring_action')){
            wp_clear_scheduled_hook('acm_scheduled_refresh');
            foreach(self::daily_slots() as $slot=>$time){
                $args=array(0,$slot);
                if(!as_has_scheduled_action('acm_scheduled_refresh',$args,'arslan-currency'))as_schedule_recurring_action(self::next_local_time($time),DAY_IN_SECONDS,'acm_scheduled_refresh',$args,'arslan-currency',true);
            }
            return;
        }
        foreach(self::daily_slots() as $slot=>$time){$args=array(0,$slot);if(!wp_next_scheduled('acm_scheduled_refresh',$args))wp_schedule_event(self::next_local_time($time),'daily','acm_scheduled_refresh',$args);}
    }

    public function scheduled_refresh(int $attempt=0,string $slot='retry'): void {
        try{Rates::instance()->refresh(true);}
        catch(\Throwable $error){
            if($attempt>=5)return;$args=array($attempt+1,'retry');
            if(function_exists('as_schedule_single_action'))as_schedule_single_action(time()+15*MINUTE_IN_SECONDS,'acm_scheduled_refresh',$args,'arslan-currency',true);
            elseif(!wp_next_scheduled('acm_scheduled_refresh',$args))wp_schedule_single_event(time()+15*MINUTE_IN_SECONDS,'acm_scheduled_refresh',$args);
        }
    }

    public static function daily_slots(): array {return array('morning'=>'09:00','afternoon'=>'16:45');}
    private static function next_local_time(string $time): int {
        $zone=new \DateTimeZone('Europe/Istanbul');$now=new \DateTimeImmutable('now',$zone);
        [$hour,$minute]=array_map('intval',explode(':',$time));$next=$now->setTime($hour,$minute,0);
        if($next<=$now)$next=$next->modify('+1 day');return $next->getTimestamp();
    }

    public static function activate(): void {
        global $wpdb;
        require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $charset=$wpdb->get_charset_collate();
        dbDelta("CREATE TABLE {$wpdb->prefix}acm_rate_history (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            currency char(3) NOT NULL,
            rate decimal(20,8) DEFAULT NULL,
            source varchar(20) NOT NULL,
            rate_date date DEFAULT NULL,
            status varchar(20) NOT NULL,
            message text DEFAULT NULL,
            user_id bigint unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY (id), KEY currency_created (currency,created_at)
        ) $charset;");
        if(!get_option('acm_settings'))add_option('acm_settings',array('USD'=>array('mode'=>'tcmb','manual_rate'=>''),'EUR'=>array('mode'=>'tcmb','manual_rate'=>''),'rounding'=>'none'));
        if(!get_option('acm_rate_state'))add_option('acm_rate_state',array());
        foreach(self::daily_slots() as $slot=>$time){$args=array(0,$slot);if(!wp_next_scheduled('acm_scheduled_refresh',$args))wp_schedule_event(self::next_local_time($time),'daily','acm_scheduled_refresh',$args);}
    }

    public static function deactivate(): void {
        wp_clear_scheduled_hook('acm_scheduled_refresh');
        if(function_exists('as_unschedule_all_actions'))as_unschedule_all_actions('acm_scheduled_refresh',null,'arslan-currency');
    }
}
