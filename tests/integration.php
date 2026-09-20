<?php
// Run: php tests/integration.php C:/xampp/htdocs/wp_site/wp-load.php
require $argv[1];
wp_set_current_user(1);
$assert=static function(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);};
$rates=\ArslanCurrencyManager\Rates::instance();$products=\ArslanCurrencyManager\Products::instance();
$old_settings=get_option('acm_settings');$old_state=get_option('acm_rate_state');$id=0;
try{
    $assert($rates->add_currency('GBP'),'GBP could not be added');
    $assert(in_array('GBP',$rates->currencies(),true),'GBP missing from enabled currencies');
    update_option('acm_rate_state',array('EUR'=>array('rate'=>55,'rate_date'=>'2026-09-19','checked_at'=>current_time('mysql',true),'fetched_at'=>current_time('mysql',true),'last_error'=>'')));
    $rates->save_settings(array('USD'=>array('mode'=>'manual','manual_rate'=>'48'),'EUR'=>array('mode'=>'manual','manual_rate'=>'50'),'GBP'=>array('mode'=>'manual','manual_rate'=>'65'),'rounding'=>'none'),1);
    $assert($rates->rate('EUR')===50.0,'Manual EUR rate failed');
    $assert($rates->convert(10,'EUR')===500.0,'EUR conversion failed');
    $p=new WC_Product_Simple();$p->set_name('ACM isolated '.wp_generate_uuid4());$p->set_status('draft');
    $assert($products->set_source($p,'EUR','10','8',true),'Source price rejected');$id=$p->save();
    $p=wc_get_product($id);$assert((float)$p->get_regular_price('edit')===500.0,'Derived regular TL price failed');$assert((float)$p->get_sale_price('edit')===400.0,'Derived sale TL price failed');
    $source=$products->source($p);$assert($source['currency']==='EUR'&&(float)$source['regular']===10.0,'Source metadata failed');
    $item=new WC_Order_Item_Product();$products->order_snapshot($item,'test',array('data'=>$p),new WC_Order());$assert($item->get_meta('_acm_source_currency',true)==='EUR','Order source snapshot failed');
    $rates->save_settings(array('USD'=>array('mode'=>'manual','manual_rate'=>'48'),'EUR'=>array('mode'=>'manual','manual_rate'=>'60'),'GBP'=>array('mode'=>'manual','manual_rate'=>'65'),'rounding'=>'none'),1);
    $products->reprice_currency('EUR',1);$p=wc_get_product($id);$assert((float)$p->get_regular_price('edit')===600.0,'Rate repricing failed');
    $severity=\ArslanCurrencyManager\Admin::instance()->severity('EUR',$rates->currency_state('EUR'));$assert($severity==='manual','Manual rate severity failed');
    echo "PASS: manual rates, source prices, TL derivation, repricing and dashboard status.\n";
}finally{
    if($id)wp_delete_post($id,true);
    if($old_settings===false)delete_option('acm_settings');else update_option('acm_settings',$old_settings);
    if($old_state===false)delete_option('acm_rate_state');else update_option('acm_rate_state',$old_state);
}
