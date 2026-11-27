<?php
declare(strict_types=1);
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/actions.php';
require __DIR__.'/../app/views.php';
ini_set('log_errors','1');
$config=require __DIR__.'/../app/config.php';
date_default_timezone_set($config['timezone']);
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
$secure=isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
session_set_cookie_params(['httponly'=>true,'secure'=>$secure,'samesite'=>'Lax','path'=>'/']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('Cache-Control: no-store');
try {
    $user=current_user();
    if ($_SERVER['REQUEST_METHOD']==='POST') handle_action($user);
    if ($_SERVER['REQUEST_METHOD']!=='GET' && $_SERVER['REQUEST_METHOD']!=='HEAD') {http_response_code(405); exit('Method not allowed.');}
    $page=val('page',$_GET) ?: ($user?'dashboard':'login');
    if (!$user && !in_array($page,['login','register'],true)) redirect('login');
    if ($user && in_array($page,['login','register'],true)) redirect();
    $club=null;
    if (!in_array($page,['login','register','dashboard','club','manage','executives','recruitment','registration','membership','records','events','tasks','apply'],true)) {http_response_code(404); exit('Page not found.');}
    if (!in_array($page,['login','register','dashboard'],true)) {
        $club=club_exists(positive($_GET['club']??null));
        if (in_array($page,['executives','recruitment','registration','membership','records'],true)) require_lead($user,(int)$club['id']);
        if ($page==='manage' && !$user['is_admin']) deny();
        if ($page==='tasks') require_task_access($user,(int)$club['id']);
    }
    if (!in_array($page,['login','register','dashboard','club','manage','executives','recruitment','registration','membership','records','events','tasks','apply'],true)) {http_response_code(404); exit('Page not found.');}
    ob_start(); render_page($page,$user,$club); $body=ob_get_clean();
    layout($page,$user,$club,$body);
} catch(DomainException $e) {
    if (ob_get_level()) ob_end_clean(); http_response_code(400); echo esc($e->getMessage());
} catch(Throwable $e) {
    if (ob_get_level()) ob_end_clean(); error_log('Club application error: '.$e::class.' '.$e->getCode()); http_response_code(500);
    layout('setup',null,null,'<section class="panel"><h1>Application unavailable</h1><p>Run scripts/setup.php first. For MySQL, verify the database service and PDO MySQL extension; for SQLite, verify PDO SQLite and the database file. See README.md.</p></section>');
}
