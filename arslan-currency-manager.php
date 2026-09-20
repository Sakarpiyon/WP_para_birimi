<?php
/**
 * Plugin Name: Para Birimi ve Günlük Kur Takip
 * Description: WooCommerce ürünlerinin TRY veya seçilen döviz cinslerindeki kaynak fiyatlarını yönetir; müşteriye her zaman TL fiyat gösterir.
 * Version: 1.0.0
 * Author: Oğuz GÜLAY
 * Author URI: https://www.linkedin.com/in/oguzgulay/
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: arslan-currency-manager
 */

defined('ABSPATH') || exit;

define('ACM_VERSION', '1.0.0');
define('ACM_FILE', __FILE__);
define('ACM_DIR', plugin_dir_path(__FILE__));
define('ACM_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function(string $class): void {
    $prefix='ArslanCurrencyManager\\';
    if(strncmp($class,$prefix,strlen($prefix))!==0)return;
    $path=ACM_DIR.'includes/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php';
    if(is_readable($path))require_once $path;
});

register_activation_hook(__FILE__, array('ArslanCurrencyManager\\Plugin','activate'));
register_deactivation_hook(__FILE__, array('ArslanCurrencyManager\\Plugin','deactivate'));

add_action('plugins_loaded', static function(): void {
    if(!class_exists('WooCommerce')){
        add_action('admin_notices',static function():void{echo '<div class="notice notice-error"><p><strong>Para Birimi ve Günlük Kur Takip</strong> için WooCommerce etkin olmalıdır.</p></div>';});
        return;
    }
    ArslanCurrencyManager\Plugin::instance()->boot();
});

/** Public integration API for Product Price Manager and other plugins. */
function acm_get_active_rate(string $currency): ?float {
    return class_exists('ArslanCurrencyManager\\Rates') ? ArslanCurrencyManager\Rates::instance()->rate($currency) : null;
}

function acm_convert_to_try(float $amount,string $currency): ?float {
    return class_exists('ArslanCurrencyManager\\Rates') ? ArslanCurrencyManager\Rates::instance()->convert($amount,$currency) : null;
}

function acm_get_enabled_currencies(): array { return class_exists('ArslanCurrencyManager\\Rates') ? ArslanCurrencyManager\Rates::instance()->product_currency_options() : array('TRY'=>'TRY — Türk Lirası'); }
function acm_get_product_source_prices(int $product_id): ?array {$product=wc_get_product($product_id);return $product&&class_exists('ArslanCurrencyManager\\Products')?ArslanCurrencyManager\Products::instance()->source($product):null;}
function acm_update_product_source_prices(int $product_id,string $currency,$regular,$sale): bool {$product=wc_get_product($product_id);if(!$product||!class_exists('ArslanCurrencyManager\\Products'))return false;$ok=ArslanCurrencyManager\Products::instance()->set_source($product,$currency,$regular,$sale,true);if($ok)$product->save();return $ok;}
