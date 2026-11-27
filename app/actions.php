<?php
declare(strict_types=1);

function handle_action(?array $user): never {
    require_csrf();
    $action=val('action',$_POST);
    if ($action==='add_recruit' && val('submit_action',$_POST)==='draft_recruit') $action='draft_recruit';
    $page='dashboard'; $club=null;
    try {
        if ($action==='login') {
            $page='login';
            if ($user) redirect();
            $login=text('login',254); $password=$_POST['password']??'';
            $account=one('SELECT * FROM users WHERE student_id=? OR email=?',[$login,strtolower($login)]);
            if (!is_string($password) || strlen($password)>72 || str_contains($password,"\0") || !$account || !password_verify($password,$account['password_hash'])) throw new DomainException('Invalid student ID, email or password.');
            session_regenerate_id(true); $_SESSION=['uid'=>(int)$account['id']];
            flash('Welcome back, '.$account['name'].'!'); redirect();
        }
        if ($action==='register') {
            $page='register'; if ($user) redirect();
            $password=$_POST['password']??'';
            if (!is_string($password) || $password!==($_POST['confirm_password']??null)) throw new DomainException('Passwords must match.');
            create_user(text('student_id',40),text('name',150),text('email',254),$password);
            flash('Account created. You can now sign in.'); redirect('login');
        }
        if (!$user) redirect('login');
        if ($action==='logout') {
            $_SESSION=[];
            if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); }
            session_destroy(); redirect('login');
        }
        if ($action==='add_club') {
            if (!$user['is_admin']) deny();
            query('INSERT INTO clubs(name) VALUES (?)',[text('club_name',120)]); flash('Club created.'); redirect();
        }
        $page=match($action) {
            'grant_lead','revoke_lead'=>'manage',
            'add_executive','delete_executive'=>'executives',
            'add_recruit','draft_recruit','save_drafts','discard_drafts'=>'recruitment',
            'apply'=>'apply', 'update_registration'=>'registration',
            'add_membership','update_membership'=>'membership', 'update_activity'=>'records',
            'add_event','delete_event','join_event','leave_event'=>'events',
            'add_task','update_task','delete_task'=>'tasks',
            default=>throw new DomainException('Unknown action.')
        };
        $club=positive($_POST['club']??null); club_exists($club);
        if (in_array($action,['grant_lead','revoke_lead'],true)) { if (!$user['is_admin']) deny(); }
        elseif (in_array($action,['add_task','update_task','delete_task'],true)) require_task_access($user,$club);
        elseif (!in_array($action,['apply','join_event','leave_event'],true)) require_lead($user,$club);
        // Reject tampered or stale record IDs rather than reporting a successful no-op.
        $targetChecks=[
            'revoke_lead'=>'SELECT 1 FROM club_leads WHERE user_id=? AND club_id=?',
            'delete_executive'=>'SELECT 1 FROM executives WHERE id=? AND club_id=?',
            'update_registration'=>'SELECT 1 FROM recruitment WHERE id=? AND club_id=?',
            'update_membership'=>'SELECT 1 FROM memberships WHERE user_id=? AND club_id=?',
            'update_activity'=>'SELECT 1 FROM memberships WHERE user_id=? AND club_id=?',
            'delete_event'=>'SELECT 1 FROM club_events WHERE id=? AND club_id=?',
            'leave_event'=>'SELECT 1 FROM club_events WHERE id=? AND club_id=?',
            'update_task'=>'SELECT 1 FROM tasks WHERE id=? AND club_id=? AND user_id=?',
            'delete_task'=>'SELECT 1 FROM tasks WHERE id=? AND club_id=? AND user_id=?',
        ];
        if (isset($targetChecks[$action])) {
            $params=[positive($_POST['id']??null),$club];
            if (in_array($action,['update_task','delete_task'],true)) $params[]=$user['id'];
            if (!one($targetChecks[$action],$params)) throw new DomainException('Record not found in this workspace.');
        }
        switch($action) {
            case 'grant_lead':
                $target=find_student(text('student_id',40));
                query('INSERT INTO club_leads(club_id,user_id) VALUES (?,?)',[$club,$target['id']]); break;
            case 'revoke_lead':
                query('DELETE FROM club_leads WHERE club_id=? AND user_id=?',[$club,positive($_POST['id']??null)]); break;
            case 'add_executive':
                $start=date_value(text('start_date',10)); $end=date_value(text('end_date',10));
                if ($end<$start) throw new DomainException('End date cannot precede start date.');
                query('INSERT INTO executives(club_id,position,name,start_date,end_date) VALUES (?,?,?,?,?)',[$club,text('position',100),text('name',150),$start,$end]); break;
            case 'delete_executive':
                query('DELETE FROM executives WHERE id=? AND club_id=?',[positive($_POST['id']??null),$club]); break;
            case 'apply':
                if (is_member($user,$club)) throw new DomainException('You already have a membership in this club.');
                $r=recruitment_data($club,(int)$user['id']); transaction(fn()=>insert_recruit($r)); break;
            case 'add_recruit': case 'draft_recruit':
                $student=text('student_id',40,false); $uid=$student!==''?(int)find_student($student)['id']:null;
                $r=recruitment_data($club,$uid);
                if ($action==='draft_recruit') {
                    if (count($_SESSION['drafts'][$club]??[])>=50) throw new DomainException('Save or discard the current draft list first.');
                    $_SESSION['drafts'][$club][]=$r;
                } else transaction(fn()=>insert_recruit($r));
                break;
            case 'save_drafts':
                $drafts=$_SESSION['drafts'][$club]??[];
                if (!$drafts) throw new DomainException('No drafts to save.');
                transaction(function()use($drafts){foreach($drafts as $r) insert_recruit($r);}); unset($_SESSION['drafts'][$club]); break;
            case 'discard_drafts': unset($_SESSION['drafts'][$club]); break;
            case 'update_registration':
                query('UPDATE recruitment SET status=? WHERE id=? AND club_id=?',[choice('status',['Pending','Selected']),positive($_POST['id']??null),$club]); break;
            case 'add_membership':
                $target=find_student(text('student_id',40));
                query('INSERT INTO memberships(club_id,user_id,plan) VALUES (?,?,?)',[$club,$target['id'],choice('plan',['Yearly','Half Yearly'])]); break;
            case 'update_membership':
                query('UPDATE memberships SET plan=? WHERE club_id=? AND user_id=?',[choice('plan',['Yearly','Half Yearly']),$club,positive($_POST['id']??null)]); break;
            case 'update_activity':
                query('UPDATE memberships SET activity=? WHERE club_id=? AND user_id=?',[choice('activity',['Active','Moderate','Inactive']),$club,positive($_POST['id']??null)]); break;
            case 'add_event':
                query('INSERT INTO club_events(club_id,name,event_date) VALUES (?,?,?)',[$club,text('name',150),date_value(text('event_date',10))]); break;
            case 'delete_event':
                query('DELETE FROM club_events WHERE id=? AND club_id=?',[positive($_POST['id']??null),$club]); break;
            case 'join_event':
                $id=positive($_POST['id']??null);
                $result=query('INSERT INTO event_participants(event_id,user_id) SELECT id,? FROM club_events WHERE id=? AND club_id=? AND event_date>=?',[$user['id'],$id,$club,date('Y-m-d')]);
                if ($result->rowCount()!==1) throw new DomainException('Event not found or registration has closed.'); break;
            case 'leave_event':
                query('DELETE FROM event_participants WHERE user_id=? AND event_id IN (SELECT id FROM club_events WHERE id=? AND club_id=?)',[$user['id'],positive($_POST['id']??null),$club]); break;
            case 'add_task':
                query('INSERT INTO tasks(club_id,user_id,name,status) VALUES (?,?,?,?)',[$club,$user['id'],text('name',150),choice('status',['pending','completed'])]); break;
            case 'update_task':
                query('UPDATE tasks SET status=? WHERE id=? AND club_id=? AND user_id=?',[choice('status',['pending','completed']),positive($_POST['id']??null),$club,$user['id']]); break;
            case 'delete_task':
                query('DELETE FROM tasks WHERE id=? AND club_id=? AND user_id=?',[positive($_POST['id']??null),$club,$user['id']]); break;
        }
        flash(match($action){'draft_recruit'=>'Applicant added to the draft list.','apply'=>'Application submitted.','save_drafts'=>'All drafts saved.','discard_drafts'=>'Draft list cleared.',default=>'Request processed successfully.'});
    } catch (DomainException $e) { flash($e->getMessage(),true); }
      catch (PDOException $e) {
        if ((int)($e->errorInfo[1]??0)===1062 || ((string)$e->getCode()==='23000' && str_contains($e->getMessage(),'UNIQUE constraint failed'))) flash('That record already exists. Please use a different value or update the existing record.',true);
        else { error_log('Club database action failed: '.$e->getCode()); flash('Database operation failed. Check the configuration and try again.',true); }
    }
    redirect($page,$club);
}
