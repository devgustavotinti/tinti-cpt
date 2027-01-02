<?php
define('ABSPATH','/wordpress/');
function plugin_dir_path($p){return dirname($p).'/';}
function plugin_dir_url($p){return 'https://example.test/plugin/';}
function add_action(){ }
function add_filter(){ }
function add_shortcode(){ }
function register_activation_hook(){ }
function get_option($k,$d=null){global $options;return $options[$k]??$d;}
function update_option($k,$v){global $options;$options[$k]=$v;}
function delete_option($k){global $options;unset($options[$k]);}
function flush_rewrite_rules(){}
function register_post_type($slug,$args){global $registered;$registered[$slug]=$args;}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower($v));}
function sanitize_text_field($v){return trim(strip_tags($v));}
function sanitize_html_class($v){return sanitize_key($v);}
function sanitize_title($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower(str_replace(' ','-',$v)));}
function post_type_exists($v){return in_array($v,['post','page','produto']);}
function ok($condition,$message){if(!$condition){throw new Exception($message);}echo "PASS: $message\n";}
$options=[];
require dirname(__DIR__) . '/plugin/tinti-cpt.php';
ok(TINTI_VERSAO==='1.3.0','version');
ok(!tinti_tem_cliente() && tinti_modelo()==='','generic theme unchanged');
tinti_instalar();
ok(tinti_tipos()===[],'generic activation creates no content');
$models=tinti_modelos();
ok(count($models)===5,'five presets');
foreach($models as $slug=>$tipo){
  $p=$tipo;
  $p['slug']=$slug;
  $p['campos']=[];
  foreach($tipo['campos'] as $k=>$c){$p['campos'][]=$c+['chave'=>$k];}
  $r=tinti_ler_formulario($p);
  ok($r && $r[0]===$slug && $r[1]['campos']===$tipo['campos'] && $r[1]['galeria'],"preset $slug fields preserved");
}
$options['tinti_tipos']=['obras'=>$models['obras']];
ok(tinti_ler_formulario($models['obras']+['slug'=>'obras'])===null,'reject duplicate');
ok(tinti_ler_formulario($models['obras']+['slug'=>'produto'])===null,'reject existing post type');
tinti_instalar();
ok(tinti_tipos()['obras']===$models['obras'] && isset($registered['obras']),'preserve existing configuration and register its type');
echo "ALL PASS";

