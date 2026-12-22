<?php
/* WHAT THIS FILE DOES: Logs you out: clears the session and the login cookie. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

start_session();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], true);
}
session_destroy();
header('Cache-Control: no-store');
?>
<!doctype html>
<meta charset="utf-8">
<title>Logging out…</title>
<body style="background:#190f16;color:#f7f1ea;font-family:system-ui;display:grid;place-items:center;height:100vh;margin:0">
<p>Logging out…</p>
<script>
// Remove the offline copies of photos and pages from this device.
(function(){
  var go=function(){location.replace('login.php');};
  try{
    if(!('caches' in window)) return go();
    caches.keys().then(function(keys){
      return Promise.all(keys.filter(function(k){return k.indexOf('lv-')===0}).map(function(k){return caches.delete(k)}));
    }).then(go,go);
    setTimeout(go,2500);
  }catch(e){go();}
  try{indexedDB.deleteDatabase('lovevault');}catch(e){}
})();
</script>
</body>
