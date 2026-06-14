<?php
// scratch inspection — products + stock, payment gateways, recent orders. Delete after use.
$q = get_posts(["post_type"=>"product","post_status"=>"any","numberposts"=>-1,"orderby"=>"ID","order"=>"ASC"]);
echo "=== PRODUCTS ===\n";
printf("%-4s %-30s %-8s %-7s %-9s %-11s %-16s %-8s\n","ID","Name","Status","Manage","StockQty","StockStat","Author","Expiry");
foreach($q as $p){
  $pid=$p->ID;
  echo sprintf("%-4d %-30s %-8s %-7s %-9s %-11s %-16s %-8s\n",
    $pid,
    substr($p->post_title,0,30),
    $p->post_status,
    get_post_meta($pid,"_manage_stock",true)?:"-",
    (string)(get_post_meta($pid,"_stock",true)===""?"-":get_post_meta($pid,"_stock",true)),
    get_post_meta($pid,"_stock_status",true)?:"-",
    get_userdata($p->post_author)->user_login,
    get_post_meta($pid,"_foodmarket_expiry_date",true)?:"-"
  );
}

echo "\n=== PAYMENT GATEWAYS (enabled) ===\n";
$gws = WC()->payment_gateways() ? WC()->payment_gateways->payment_gateways() : [];
foreach($gws as $id=>$gw){
  echo sprintf("%-22s enabled=%-4s title=%s\n",$id,$gw->enabled,$gw->get_title());
}

echo "\n=== RECENT ORDERS ===\n";
$orders = wc_get_orders(["limit"=>20,"orderby"=>"ID","order"=>"DESC"]);
foreach($orders as $o){
  echo sprintf("#%-5d status=%-12s total=%-8s payment=%-18s\n",
    $o->get_id(), $o->get_status(), $o->get_total(), $o->get_payment_method());
}
echo "\nDONE\n";
