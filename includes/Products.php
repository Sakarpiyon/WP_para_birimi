<?php
namespace ArslanCurrencyManager;

final class Products {
    public const CURRENCY='_acm_source_currency';
    public const REGULAR='_acm_source_regular';
    public const SALE='_acm_source_sale';
    public const RATE='_acm_conversion_rate';
    public const RATE_DATE='_acm_rate_date';
    private static ?self $instance=null;
    private bool $converting=false;
    public static function instance(): self { return self::$instance ??= new self(); }

    public function register(): void {
        add_action('woocommerce_product_options_pricing',array($this,'fields'));
        add_action('woocommerce_admin_process_product_object',array($this,'save_product'),30);
        add_action('woocommerce_variation_options_pricing',array($this,'variation_fields'),20,3);
        add_action('woocommerce_save_product_variation',array($this,'save_variation'),30,2);
        add_filter('manage_edit-product_columns',array($this,'columns'),25);
        add_action('manage_product_posts_custom_column',array($this,'column'),10,2);
        add_filter('manage_edit-product_sortable_columns',array($this,'sortable_columns'));
        add_action('pre_get_posts',array($this,'sort_columns'));
        add_filter('posts_clauses',array($this,'sort_clauses'),20,2);
        add_action('woocommerce_product_bulk_edit_end',array($this,'bulk_fields'));
        add_action('woocommerce_product_bulk_edit_save',array($this,'bulk_save'));
        add_action('woocommerce_product_quick_edit_end',array($this,'quick_fields'));
        add_action('woocommerce_product_quick_edit_save',array($this,'quick_save'));
        add_action('woocommerce_checkout_create_order_line_item',array($this,'order_snapshot'),10,4);
    }

    public function source(
        \WC_Product $product
    ): array {
        $currency=strtoupper((string)$product->get_meta(self::CURRENCY,true));if(!isset(Rates::instance()->product_currency_options()[$currency]))$currency='TRY';
        $regular=$product->get_meta(self::REGULAR,true);$sale=$product->get_meta(self::SALE,true);
        if($regular==='')$regular=$product->get_regular_price('edit');if($sale==='')$sale=$product->get_sale_price('edit');
        return array('currency'=>$currency,'regular'=>$regular,'sale'=>$sale,'rate'=>$currency==='TRY'?1:$product->get_meta(self::RATE,true),'rate_date'=>$product->get_meta(self::RATE_DATE,true));
    }

    public function fields(): void {
        global $product_object;if(!$product_object instanceof \WC_Product)return;$s=$this->source($product_object);
        echo '<div class="options_group acm-source-pricing"><p class="form-field"><strong>Kaynak fiyat bilgileri</strong><br><span class="description">Dövizli kaynak fiyatları aktif kurla TL’ye çevrilir; mağazada ve siparişte daima TL kullanılır.</span></p>';
        woocommerce_wp_select(array('id'=>self::CURRENCY,'label'=>'Kaynak para birimi','value'=>$s['currency'],'options'=>Rates::instance()->product_currency_options()));
        woocommerce_wp_text_input(array('id'=>self::REGULAR,'label'=>'Kaynak normal fiyat','value'=>$s['regular'],'data_type'=>'price'));
        woocommerce_wp_text_input(array('id'=>self::SALE,'label'=>'Kaynak indirimli fiyat','value'=>$s['sale'],'data_type'=>'price','description'=>'Boş bırakılırsa indirim uygulanmaz.'));
        echo '<p class="form-field"><label>Aktif dönüşüm</label><span>'.esc_html($s['currency']==='TRY'?'1 TRY':(($s['rate']?:'Kur yok').' TRY · '.($s['rate_date']?:'Tarih yok'))).'</span></p></div>';
    }

    public function save_product(\WC_Product $product): void {
        if($this->converting||!isset($_POST[self::CURRENCY]))return;
        $currency=$this->clean_currency(wp_unslash($_POST[self::CURRENCY]));
        $regular=$this->clean_price($_POST[self::REGULAR]??'');$sale=$this->clean_price($_POST[self::SALE]??'');
        if($regular===''&&$currency!=='TRY'){\WC_Admin_Meta_Boxes::add_error('Dövizli ürün için kaynak normal fiyat gereklidir.');return;}
        $this->set_source($product,$currency,$regular,$sale,true);
    }

    public function variation_fields(int $loop,array $variation_data,\WP_Post $variation): void {
        $p=wc_get_product($variation->ID);if(!$p)return;$s=$this->source($p);
        echo '<div class="form-row form-row-full"><strong>Kaynak fiyat bilgileri</strong></div>';
        woocommerce_wp_select(array('id'=>"acm_variation_currency_$loop",'name'=>"acm_variation_currency[$loop]",'label'=>'Kaynak para birimi','value'=>$s['currency'],'wrapper_class'=>'form-row form-row-first','options'=>Rates::instance()->product_currency_options()));
        woocommerce_wp_text_input(array('id'=>"acm_variation_regular_$loop",'name'=>"acm_variation_regular[$loop]",'label'=>'Kaynak normal fiyat','value'=>$s['regular'],'data_type'=>'price','wrapper_class'=>'form-row form-row-last'));
        woocommerce_wp_text_input(array('id'=>"acm_variation_sale_$loop",'name'=>"acm_variation_sale[$loop]",'label'=>'Kaynak indirimli fiyat','value'=>$s['sale'],'data_type'=>'price','wrapper_class'=>'form-row form-row-first'));
    }
    public function save_variation(int $variation_id,int $loop): void {
        if(!isset($_POST['acm_variation_currency'][$loop]))return;$p=wc_get_product($variation_id);if(!$p)return;
        $this->set_source($p,$this->clean_currency($_POST['acm_variation_currency'][$loop]),$this->clean_price($_POST['acm_variation_regular'][$loop]??''),$this->clean_price($_POST['acm_variation_sale'][$loop]??''),true);$p->save();
    }

    public function set_source(\WC_Product $product,string $currency,$regular,$sale,bool $derive): bool {
        $currency=$this->clean_currency($currency);$regular=$this->clean_price($regular);$sale=$this->clean_price($sale);
        if($sale!==''&&$regular!==''&&(float)$sale>=(float)$regular){if(is_admin())\WC_Admin_Meta_Boxes::add_error('Kaynak indirimli fiyat, kaynak normal fiyattan küçük olmalıdır.');return false;}
        $product->update_meta_data(self::CURRENCY,$currency);$product->update_meta_data(self::REGULAR,$regular);$product->update_meta_data(self::SALE,$sale);
        if($derive&&!$this->derive($product,$currency,$regular,$sale))return false;
        return true;
    }

    private function derive(\WC_Product $product,string $currency,$regular,$sale): bool {
        $rate=Rates::instance()->rate($currency);if($rate===null){if(is_admin())\WC_Admin_Meta_Boxes::add_error("$currency kuru bulunamadığı için TL fiyatı hesaplanamadı. Son geçerli TL fiyat korundu.");return false;}
        $state=Rates::instance()->currency_state($currency);$product->update_meta_data(self::RATE,$rate);$product->update_meta_data(self::RATE_DATE,$currency==='TRY'?current_time('Y-m-d'):($state['rate_date']??''));
        $product->set_regular_price($regular===''?'':wc_format_decimal(Rates::instance()->convert((float)$regular,$currency),6));
        $product->set_sale_price($sale===''?'':wc_format_decimal(Rates::instance()->convert((float)$sale,$currency),6));return true;
    }

    private function clean_currency($value): string {$v=strtoupper(sanitize_text_field((string)$value));return isset(Rates::instance()->product_currency_options()[$v])?$v:'TRY';}
    private function clean_price($value): string { $v=wc_format_decimal(wp_unslash((string)$value),6);return $v===''?'':$v; }

    public function columns(array $columns): array {
        $out=array();foreach($columns as $key=>$label){$out[$key]=$label;if($key==='price'){$out['acm_currency']='Kaynak PB';$out['acm_source_prices']='Kaynak Fiyat';}}return $out;
    }
    public function column(string $column,int $post_id): void {
        if(!in_array($column,array('acm_currency','acm_source_prices'),true))return;$p=wc_get_product($post_id);if(!$p)return;$s=$this->source($p);
        if($column==='acm_currency')echo '<strong>'.esc_html($s['currency']).'</strong><span class="acm-quick-data" hidden data-currency="'.esc_attr($s['currency']).'" data-regular="'.esc_attr($s['regular']).'" data-sale="'.esc_attr($s['sale']).'"></span>';
        else echo esc_html(($s['regular']===''?'—':$s['regular']).($s['sale']!==''?' / '.$s['sale']:''));
    }
    public function sortable_columns(array $columns): array {$columns['acm_currency']='acm_currency';$columns['acm_source_prices']='acm_source_regular';return $columns;}
    public function sort_columns(\WP_Query $query): void {if(!is_admin()||!$query->is_main_query()||$query->get('post_type')!=='product')return;if(in_array($query->get('orderby'),array('acm_currency','acm_source_regular'),true))$query->set('acm_source_orderby',$query->get('orderby'));}
    public function sort_clauses(array $clauses,\WP_Query $query): array {
        global $wpdb;$field=$query->get('acm_source_orderby');if(!in_array($field,array('acm_currency','acm_source_regular'),true))return $clauses;$order=strtoupper((string)$query->get('order'))==='DESC'?'DESC':'ASC';
        if($field==='acm_currency')$clauses['orderby']="COALESCE(NULLIF((SELECT pm.meta_value FROM {$wpdb->postmeta} pm WHERE pm.post_id={$wpdb->posts}.ID AND pm.meta_key='".self::CURRENCY."' LIMIT 1),''),'TRY') $order, {$wpdb->posts}.ID $order";
        else $clauses['orderby']="CAST(COALESCE(NULLIF((SELECT pm.meta_value FROM {$wpdb->postmeta} pm WHERE pm.post_id={$wpdb->posts}.ID AND pm.meta_key='".self::REGULAR."' LIMIT 1),''),NULLIF((SELECT wp.meta_value FROM {$wpdb->postmeta} wp WHERE wp.post_id={$wpdb->posts}.ID AND wp.meta_key='_regular_price' LIMIT 1),''),'0') AS DECIMAL(20,6)) $order, {$wpdb->posts}.ID $order";
        return $clauses;
    }

    public function quick_fields(): void {$options='';foreach(Rates::instance()->product_currency_options() as $code=>$label)$options.='<option value="'.esc_attr($code).'">'.esc_html($label).'</option>';echo '<div class="acm-quick-fields"><label><span class="title">Kaynak para birimi</span><span class="input-text-wrap"><select name="acm_quick_currency">'.$options.'</select></span></label><label><span class="title">Kaynak normal fiyat</span><span class="input-text-wrap"><input type="text" name="acm_quick_regular"></span></label><label><span class="title">Kaynak indirimli fiyat</span><span class="input-text-wrap"><input type="text" name="acm_quick_sale"></span></label></div>';}
    public function quick_save(\WC_Product $product): void {if(!isset($_REQUEST['acm_quick_currency']))return;$this->set_source($product,$this->clean_currency($_REQUEST['acm_quick_currency']),$this->clean_price($_REQUEST['acm_quick_regular']??''),$this->clean_price($_REQUEST['acm_quick_sale']??''),true);}
    public function bulk_fields(): void {$options='<option value="">— Değiştirme —</option>';foreach(Rates::instance()->product_currency_options() as $code=>$label)$options.='<option value="'.esc_attr($code).'">'.esc_html($label).'</option>';echo '<div class="inline-edit-group"><label><span class="title">Kaynak para birimi</span><select name="acm_bulk_currency">'.$options.'</select></label></div><div class="inline-edit-group"><label><span class="title">Kaynak normal fiyat</span><select name="acm_bulk_regular_action"><option value="">— Değiştirme —</option><option value="set">Sabit değer</option><option value="increase">Yüzde artır</option><option value="decrease">Yüzde azalt</option></select><input type="number" step="0.01" min="0" name="acm_bulk_regular_value"></label><label><span class="title">Kaynak indirimli fiyat</span><select name="acm_bulk_sale_action"><option value="">— Değiştirme —</option><option value="set">Sabit değer</option><option value="increase">Yüzde artır</option><option value="decrease">Yüzde azalt</option><option value="remove">Kaldır</option></select><input type="number" step="0.01" min="0" name="acm_bulk_sale_value"></label></div>';}
    public function bulk_save(\WC_Product $product): void {
        $s=$this->source($product);$currency=empty($_REQUEST['acm_bulk_currency'])?$s['currency']:$this->clean_currency($_REQUEST['acm_bulk_currency']);
        $regular=$this->bulk_amount($s['regular'],$_REQUEST['acm_bulk_regular_action']??'',$_REQUEST['acm_bulk_regular_value']??'');
        $sale=$this->bulk_amount($s['sale'],$_REQUEST['acm_bulk_sale_action']??'',$_REQUEST['acm_bulk_sale_value']??'');
        $this->set_source($product,$currency,$regular,$sale,true);
    }
    private function bulk_amount($current,string $action,$value): string {if($action==='')return (string)$current;if($action==='remove')return '';$number=(float)$current;$input=(float)str_replace(',','.',(string)$value);return wc_format_decimal(match($action){'set'=>$input,'increase'=>$number*(1+$input/100),'decrease'=>$number*(1-$input/100),default=>$number},6);}

    public function order_snapshot(\WC_Order_Item_Product $item,string $cart_item_key,array $values,\WC_Order $order): void {
        $product=$values['data']??null;if(!$product instanceof \WC_Product)return;$s=$this->source($product);
        $item->add_meta_data('_acm_source_currency',$s['currency'],true);$item->add_meta_data('_acm_source_regular',$s['regular'],true);$item->add_meta_data('_acm_source_sale',$s['sale'],true);$item->add_meta_data('_acm_conversion_rate',$s['rate']?:1,true);$item->add_meta_data('_acm_rate_date',$s['rate_date'],true);
    }

    public function queue_reprice(string $currency): void {if(function_exists('as_enqueue_async_action'))as_enqueue_async_action('acm_reprice_currency',array(strtoupper($currency),1),'arslan-currency',true);else wp_schedule_single_event(time()+5,'acm_reprice_currency',array(strtoupper($currency),1));}
    public function reprice_currency(string $currency,int $page=1): void {
        $ids=get_posts(array('post_type'=>array('product','product_variation'),'post_status'=>array('publish','private','draft','pending','future'),'posts_per_page'=>100,'paged'=>max(1,$page),'fields'=>'ids','orderby'=>'ID','order'=>'ASC','meta_query'=>array(array('key'=>self::CURRENCY,'value'=>$currency))));
        $parents=array();$this->converting=true;try{foreach($ids as $id){$p=wc_get_product($id);if(!$p)continue;$s=$this->source($p);if($this->derive($p,$currency,$s['regular'],$s['sale'])){$p->save();if($p->is_type('variation'))$parents[$p->get_parent_id()]=true;}}foreach(array_keys($parents) as $parent_id)\WC_Product_Variable::sync($parent_id);}finally{$this->converting=false;}
        if(count($ids)===100){if(function_exists('as_enqueue_async_action'))as_enqueue_async_action('acm_reprice_currency',array($currency,$page+1),'arslan-currency',true);else wp_schedule_single_event(time()+5,'acm_reprice_currency',array($currency,$page+1));}
    }
}
