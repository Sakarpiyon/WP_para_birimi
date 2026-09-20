<?php
namespace ArslanCurrencyManager;

final class Admin {
    private static ?self $instance=null;
    public static function instance(): self {return self::$instance??=new self();}
    public function register(): void {
        add_action('admin_menu',array($this,'menu'));
        add_action('admin_enqueue_scripts',array($this,'assets'));
        add_action('wp_dashboard_setup',array($this,'dashboard'));
        add_action('admin_notices',array($this,'notices'));
        add_action('admin_post_acm_save_settings',array($this,'save'));
        add_action('admin_post_acm_refresh_rates',array($this,'refresh'));
        add_action('admin_post_acm_add_currency',array($this,'add_currency'));
        add_action('admin_post_acm_remove_currency',array($this,'remove_currency'));
    }
    public function menu(): void {
        add_menu_page('Para Birimi ve Günlük Kur Takip','Kur Takibi','manage_woocommerce','acm-currency',array($this,'dashboard_page'),'dashicons-money-alt',57);
        add_submenu_page('acm-currency','Genel Bakış','Genel Bakış','manage_woocommerce','acm-currency',array($this,'dashboard_page'));
        add_submenu_page('acm-currency','Kur ve Dönüşüm Ayarları','Ayarlar','manage_woocommerce','acm-settings',array($this,'settings_page'));
        add_submenu_page('acm-currency','Hakkında','Hakkında','manage_woocommerce','acm-about',array($this,'about_page'));
    }
    public function assets(string $hook): void {
        if(str_contains($hook,'acm-')||$hook==='index.php'||$hook==='edit.php')wp_enqueue_style('acm-admin',ACM_URL.'assets/admin.css',array(),(string)filemtime(ACM_DIR.'assets/admin.css'));
        if($hook==='edit.php')wp_enqueue_script('acm-products',ACM_URL.'assets/products.js',array('jquery','inline-edit-post'),(string)filemtime(ACM_DIR.'assets/products.js'),true);
    }
    private function rate_context(): array {$settings=Rates::instance()->settings();$currencies=Rates::instance()->currencies();$states=array();foreach($currencies as $currency)$states[$currency]=Rates::instance()->currency_state($currency);$times=array();foreach(Plugin::daily_slots() as $slot=>$unused){$args=array(0,$slot);$time=function_exists('as_next_scheduled_action')?as_next_scheduled_action('acm_scheduled_refresh',$args,'arslan-currency'):wp_next_scheduled('acm_scheduled_refresh',$args);if(is_numeric($time))$times[]=(int)$time;}$next=$times?min($times):false;return compact('settings','currencies','states','next');}
    public function dashboard_page(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');extract($this->rate_context());$counts=$this->product_counts();include ACM_DIR.'admin/views/dashboard.php';}
    public function settings_page(): void {global $wpdb;if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');extract($this->rate_context());$history=$wpdb->get_results("SELECT currency,rate,source,rate_date,status,message,created_at FROM {$wpdb->prefix}acm_rate_history ORDER BY id DESC LIMIT 20",ARRAY_A);include ACM_DIR.'admin/views/settings.php';}
    public function about_page(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');include ACM_DIR.'admin/views/about.php';}
    private function product_counts(): array {
        global $wpdb;$counts=array('TRY'=>array('active'=>0,'passive'=>0));foreach(Rates::instance()->currencies() as $currency)$counts[$currency]=array('active'=>0,'passive'=>0);
        $rows=$wpdb->get_results($wpdb->prepare("SELECT COALESCE(NULLIF(pm.meta_value,''),'TRY') currency, SUM(CASE WHEN p.post_status='publish' THEN 1 ELSE 0 END) active_count, SUM(CASE WHEN p.post_status<>'publish' THEN 1 ELSE 0 END) passive_count FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id=p.ID AND pm.meta_key=%s WHERE p.post_type='product' AND p.post_status IN ('publish','private','draft','pending','future') GROUP BY currency",Products::CURRENCY),ARRAY_A);
        foreach($rows as $row){$currency=strtoupper((string)$row['currency']);if(!isset($counts[$currency]))$counts[$currency]=array('active'=>0,'passive'=>0);$counts[$currency]['active']+=(int)$row['active_count'];$counts[$currency]['passive']+=(int)$row['passive_count'];}return $counts;
    }
    public function save(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');check_admin_referer('acm_save_settings');try{Rates::instance()->save_settings($_POST['acm']??array(),get_current_user_id());$this->redirect('settings-saved');}catch(\Throwable $e){$this->redirect('error',$e->getMessage());}}
    public function refresh(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');check_admin_referer('acm_refresh_rates');try{$r=Rates::instance()->refresh(true);$this->redirect('rates-refreshed',$r['message']);}catch(\Throwable $e){$this->redirect('error',$e->getMessage());}}
    public function add_currency(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');check_admin_referer('acm_add_currency');$currency=strtoupper(sanitize_key(wp_unslash($_POST['currency']??'')));$ok=Rates::instance()->add_currency($currency);$this->redirect($ok?'currency-added':'error',$ok?$currency.' eklendi.':'Geçersiz para birimi.');}
    public function remove_currency(): void {if(!current_user_can('manage_woocommerce'))wp_die('Yetkiniz yok.');$currency=strtoupper(sanitize_key(wp_unslash($_GET['currency']??'')));check_admin_referer('acm_remove_currency_'.$currency);$ok=Rates::instance()->remove_currency($currency);$this->redirect($ok?'currency-removed':'error',$ok?$currency.' kaldırıldı.':'Bu para birimi ürünlerde kullanıldığı için kaldırılamadı.');}
    private function redirect(string $status,string $message=''): void {wp_safe_redirect(add_query_arg(array('page'=>'acm-settings','acm_status'=>$status,'acm_message'=>$message),admin_url('admin.php')));exit;}
    public function dashboard(): void {if(current_user_can('manage_woocommerce'))wp_add_dashboard_widget('acm_rates_widget','Kur Bilgileri',array($this,'widget'));}
    public function widget(): void {extract($this->rate_context());include ACM_DIR.'admin/views/widget.php';}
    public function severity(string $currency,array $state): string {
        if(Rates::instance()->mode($currency)==='manual')return 'manual';
        if(empty($state['rate']))return 'critical';
        $last=!empty($state['fetched_at'])?strtotime($state['fetched_at'].' UTC'):0;$age=$last?time()-$last:PHP_INT_MAX;
        if(!empty($state['last_error'])&&$age>2*DAY_IN_SECONDS)return 'critical';
        if(!empty($state['last_error']))return 'warning';
        if($age>DAY_IN_SECONDS)return 'warning';return 'ok';
    }
    public function notices(): void {
        if(!current_user_can('manage_woocommerce'))return;if(get_woocommerce_currency()!=='TRY')echo '<div class="notice notice-error"><p><strong>Para Birimi ve Günlük Kur Takip:</strong> WooCommerce mağaza para birimi TRY olmalıdır. Kaynak fiyatlar farklı para biriminde olabilir ancak müşteriye yansıyan fiyat TL’dir.</p></div>';$problems=array();foreach(Rates::instance()->currencies() as $currency){$state=Rates::instance()->currency_state($currency);if($this->severity($currency,$state)==='critical')$problems[]=$currency;}
        if(!$problems)return;$url=admin_url('admin.php?page=acm-settings');echo '<div class="notice notice-error"><p><strong>Kur bilgileri güncel değil:</strong> '.esc_html(implode(', ',$problems)).' kurları iki günden uzun süredir güncellenemiyor veya hiç alınmadı. Dövizli ürünlerin TL fiyatları son geçerli kurda kalır. <a href="'.esc_url($url).'">Kur ayarlarını kontrol edin</a>.</p></div>';
    }
}
