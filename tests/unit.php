<?php
declare(strict_types=1);
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/views.php';
date_default_timezone_set('Asia/Dhaka');
function check(bool $condition,string $label): void {if(!$condition) throw new RuntimeException('FAIL: '.$label);echo "PASS: $label\n";}
function rejects(callable $fn,string $label): void {try{$fn();}catch(DomainException $e){check(true,$label);return;}check(false,$label);}
check(fee('Yearly')===1000 && fee('Half Yearly')===500,'membership fee mapping');
rejects(fn()=>fee('Other'),'invalid plan');
check(date_value('2024-02-29')==='2024-02-29','leap day');
rejects(fn()=>date_value('2025-02-29'),'invalid date');
rejects(fn()=>date_value('2026-04-31'),'invalid month day');
check(positive('23')===23,'positive integer');
rejects(fn()=>positive('1 OR 1=1'),'malicious ID');
rejects(fn()=>positive(['1']),'array ID');
rejects(fn()=>positive('0'),'zero ID');
check(esc('<script>"')==='&lt;script&gt;&quot;','HTML escaping');
$a=account_fields('Student_1','Test User','TEST@example.org','TestPass123');
check($a[2]==='test@example.org' && password_verify('TestPass123',$a[3]) && $a[3]!=='TestPass123','hashed password and normalized email');
rejects(fn()=>account_fields('x','Test','bad','TestPass123'),'invalid email');
rejects(fn()=>account_fields('x','Test','test@example.org','123'),'weak password');
rejects(fn()=>student_id('abc space'),'invalid student ID');
$_POST=['first_name'=>'Test','middle_name'=>'','last_name'=>'Applicant','dob'=>'2000-01-01','mobile'=>['01712345678','+8801712345678','']];
$r=recruitment_data(4,7);
check($r['club']===4 && $r['uid']===7 && $r['phones']===['+8801712345678'] && $r['middle']==='','recruitment phone normalization and optional middle name');
$_POST['dob']='2999-01-01';rejects(fn()=>recruitment_data(4,7),'future birth date');
$_POST['dob']='2000-01-01';$_POST['mobile']=['123'];rejects(fn()=>recruitment_data(4,7),'invalid mobile');
$_SESSION=[];check(strlen(csrf())===64 && csrf()===csrf(),'stable CSRF token');
$_GET=['page'=>'register'];ob_start();render_page('register',null,null);$html=ob_get_clean();check(str_contains($html,'confirm_password')&&str_contains($html,csrf()),'registration form and CSRF');
echo "All local unit checks passed.\n";
