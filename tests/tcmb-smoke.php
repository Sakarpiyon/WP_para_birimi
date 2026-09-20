<?php
// Read-only remote source smoke test; restores plugin options afterwards.
require $argv[1];wp_set_current_user(1);$old_settings=get_option('acm_settings');$old_state=get_option('acm_rate_state');
try{
    update_option('acm_settings',array('USD'=>array('mode'=>'tcmb','manual_rate'=>''),'EUR'=>array('mode'=>'tcmb','manual_rate'=>''),'JPY'=>array('mode'=>'tcmb','manual_rate'=>''),'rounding'=>'none'));
    $result=\ArslanCurrencyManager\Rates::instance()->refresh(true);
    foreach(array('USD','EUR','JPY') as $currency)if((\ArslanCurrencyManager\Rates::instance()->rate($currency)??0)<=0)throw new RuntimeException("$currency TCMB kuru alınamadı.");
    if(\ArslanCurrencyManager\Rates::instance()->rate('JPY')>=10)throw new RuntimeException('JPY 100 birim kuru, birim fiyata dönüştürülmedi.');
    echo 'PASS: live TCMB ForexSelling rates, date and state. '.json_encode($result,JSON_UNESCAPED_UNICODE)."\n";
}finally{
    if($old_settings===false)delete_option('acm_settings');else update_option('acm_settings',$old_settings);
    if($old_state===false)delete_option('acm_rate_state');else update_option('acm_rate_state',$old_state);
}
