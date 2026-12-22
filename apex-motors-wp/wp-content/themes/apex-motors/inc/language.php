<?php
declare(strict_types=1);
defined( 'ABSPATH' ) || exit;

function apex_vi_active(): bool {
 return !is_admin() && isset($_COOKIE['apex_language']) && 'vi' === $_COOKIE['apex_language'];
}

function apex_vi_dictionary(): array {
 static $map;
 if (!isset($map)) {
  $map = json_decode(file_get_contents(__DIR__.'/../languages/vi.json'),true) ?: [];
 }
 return $map;
}

function apex_vi_text(string $text): string {
 return apex_vi_dictionary()[$text] ?? $text;
}

add_action('wp_enqueue_scripts',static function(){
 apex_motors_enqueue_style_file('apex-language','assets/css/language.css',['apex-motors-components']);
 apex_motors_enqueue_script_file('apex-language','assets/js/language.js',[]);
 if(apex_vi_active()){
  wp_add_inline_script('apex-language','window.apexVI='.wp_json_encode(apex_vi_dictionary(),JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP).';','before');
 }
},40);
add_action('send_headers',static function(){
 if (!is_admin() && !headers_sent()) header('Vary: Cookie',false);
});
if(!apex_vi_active()) return;

add_filter('language_attributes',static function($html){
 return preg_replace('/\blang="[^"]*"/','lang="vi"',$html);
});
foreach(['apex-motors','apex-motors-core','woocommerce'] as $domain){
 add_filter('gettext_'.$domain,static function($translation,$text){
  return apex_vi_dictionary()[$text] ?? $translation;
 },20,2);
 add_filter('ngettext_'.$domain,static function($translation,$single){
  return apex_vi_dictionary()[$single] ?? $translation;
 },20,2);
}
add_filter('nav_menu_item_title','apex_vi_text');
add_filter('document_title_parts',static function($parts){
 return array_map('apex_vi_text',$parts);
});
add_filter('woocommerce_product_get_short_description','apex_vi_text');
add_filter('woocommerce_product_variation_get_short_description','apex_vi_text');
add_filter('the_content',static function($text){
 if(!is_singular('product') || !is_string($text))return $text;
 $parts = preg_split('/(\R\s*\R)/u',$text,-1,PREG_SPLIT_DELIM_CAPTURE);
 return implode('',array_map('apex_vi_text',$parts));
},5);
add_action('after_setup_theme',static function(){
 foreach(array_keys(apex_motors_customizer_defaults()) as $key){
  add_filter('theme_mod_'.$key,static fn($value)=>is_string($value)?apex_vi_text($value):$value);
 }
},20);
