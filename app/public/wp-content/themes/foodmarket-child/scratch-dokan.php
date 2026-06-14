<?php
// scratch — Dokan selling/order options + seller order caps + COD gateway. Delete after use.
echo "=== dokan_selling option ===\n";
$sel = get_option('dokan_selling', []);
foreach(['order_status_change','enable_min_max_quantity','vendor_duplicate_product'] as $k){
  echo sprintf("  %-30s = %s\n", $k, var_export($sel[$k] ?? '(unset)', true));
}
echo "  (full keys: ".implode(', ', array_keys($sel)).")\n";

echo "\n=== dokan_general option keys ===\n";
$gen = get_option('dokan_general', []);
echo "  ".implode(', ', array_keys($gen))."\n";

echo "\n=== seller role caps (order-related) ===\n";
$role = get_role('seller');
if($role){
  foreach($role->capabilities as $cap=>$has){
    if(strpos($cap,'order')!==false || strpos($cap,'shop_order')!==false || strpos($cap,'dokan')!==false){
      echo "  $cap = ".($has?'yes':'no')."\n";
    }
  }
} else { echo "  (no seller role)\n"; }

echo "\n=== COD gateway settings ===\n";
$cod = get_option('woocommerce_cod_settings', []);
foreach($cod as $k=>$v){ echo sprintf("  %-22s = %s\n",$k, is_scalar($v)?$v:json_encode($v)); }

echo "\n=== Dokan order sync / suborder check (order #88 COD) ===\n";
$o = wc_get_order(88);
if($o){
  echo "  #88 parent=".$o->get_parent_id()." status=".$o->get_status()." seller_meta=".$o->get_meta('_dokan_vendor_id')."\n";
}
echo "\nDONE\n";
