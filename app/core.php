<?php
declare(strict_types=1);

function db(): PDO {
    static $db = null;
    if ($db === null) {
        $c = require __DIR__ . '/config.php';
        if ($c['driver'] === 'sqlite') {
            $db = new PDO('sqlite:' . $c['sqlite_path'], null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
            $db->exec('PRAGMA foreign_keys = ON');
            $db->exec('PRAGMA busy_timeout = 5000');
        } elseif ($c['driver'] === 'mysql') {
            $db = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
        } else throw new RuntimeException('Unsupported database driver.');
    }
    return $db;
}
function query(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function rows(string $sql, array $params = []): array { return query($sql, $params)->fetchAll(); }
function one(string $sql, array $params = []): ?array { return query($sql, $params)->fetch() ?: null; }
function esc(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function val(string $key, array $source = []): string {
    $v = $source[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}
function text(string $key, int $max, bool $required = true): string {
    $v = val($key, $_POST);
    if (($required && $v === '') || strlen($v) > $max) throw new DomainException('Invalid ' . str_replace('_', ' ', $key) . '.');
    return $v;
}
function positive(mixed $v): int {
    if (!is_string($v) && !is_int($v)) throw new DomainException('Invalid ID.');
    $n = filter_var($v, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
    if ($n === false) throw new DomainException('Invalid ID.');
    return $n;
}
function choice(string $key, array $allowed): string {
    $v = val($key, $_POST);
    if (!in_array($v, $allowed, true)) throw new DomainException('Invalid ' . str_replace('_',' ',$key) . '.');
    return $v;
}
function date_value(string $v): string {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v) || !checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4)) || $v < '1000-01-01') throw new DomainException('Enter a valid date.');
    return $v;
}
function age(string $dob): int { return (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y; }
function fee(string $plan): int { return match($plan) { 'Yearly'=>1000, 'Half Yearly'=>500, default=>throw new DomainException('Invalid membership plan.') }; }
function student_id(string $v): string {
    if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $v)) throw new DomainException('Use a valid student ID (letters, numbers, hyphen or underscore).');
    return $v;
}
function account_fields(string $student, string $name, string $email, string $password): array {
    $student = student_id(trim($student)); $name = trim($name); $email = strtolower(trim($email));
    if ($name === '' || strlen($name)>150) throw new DomainException('Enter a valid full name.');
    if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Enter a valid email address.');
    if (strlen($password)<8 || strlen($password)>72 || str_contains($password,"\0")) throw new DomainException('Password must be 8–72 bytes long and cannot contain a null byte.');
    return [$student,$name,$email,password_hash($password,PASSWORD_DEFAULT)];
}
function create_user(string $student, string $name, string $email, string $password, bool $admin=false): int {
    $data = account_fields($student,$name,$email,$password);
    query('INSERT INTO users(student_id,name,email,password_hash,is_admin) VALUES (?,?,?,?,?)', [...$data,(int)$admin]);
    return (int)db()->lastInsertId();
}
function current_user(): ?array {
    if (!isset($_SESSION['uid'])) return null;
    return one('SELECT id,student_id,name,email,is_admin FROM users WHERE id=?', [$_SESSION['uid']]);
}
function url(string $page='dashboard', ?int $club=null): string { return 'index.php?' . http_build_query(array_filter(['page'=>$page,'club'=>$club],fn($v)=>$v!==null)); }
function redirect(string $page='dashboard', ?int $club=null): never { header('Location: '.url($page,$club),true,303); exit; }
function flash(string $message, bool $error=false): void { $_SESSION['flash']=['message'=>$message,'error'=>$error]; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function require_csrf(): void {
    $token = val('csrf',$_POST);
    if ($token==='' || !hash_equals(csrf(),$token)) { http_response_code(403); exit('Invalid or expired form token. Reload the page and try again.'); }
}
function deny(): never { http_response_code(403); exit('Access denied. Return to the dashboard.'); }
function is_lead(array $user,int $club): bool {
    return (bool)$user['is_admin'] || one('SELECT 1 FROM club_leads WHERE club_id=? AND user_id=?',[$club,$user['id']])!==null;
}
function is_member(array $user,int $club): bool { return one('SELECT 1 FROM memberships WHERE club_id=? AND user_id=?',[$club,$user['id']])!==null; }
function require_lead(array $user,int $club): void { if (!is_lead($user,$club)) deny(); }
function require_task_access(array $user,int $club): void { if (!is_lead($user,$club) && !is_member($user,$club)) deny(); }
function club_exists(int $club): array {
    $row=one('SELECT * FROM clubs WHERE id=?',[$club]);
    if (!$row) { http_response_code(404); exit('Club not found.'); }
    return $row;
}
function find_student(string $student): array {
    $u=one('SELECT id,student_id,name FROM users WHERE student_id=?',[student_id($student)]);
    if (!$u) throw new DomainException('Student account not found. Ask the student to register first.');
    return $u;
}
function recruitment_data(int $club, ?int $uid): array {
    $dob=date_value(val('dob',$_POST));
    if ($dob > date('Y-m-d') || age($dob)>120) throw new DomainException('Enter a valid date of birth.');
    $raw=$_POST['mobile'] ?? [];
    if (!is_array($raw) || count($raw)>3) throw new DomainException('Enter up to three mobile numbers.');
    $phones=[];
    foreach ($raw as $number) {
        if (!is_string($number)) throw new DomainException('Invalid mobile number.');
        $number=trim($number); if ($number==='') continue;
        if (preg_match('/^01[3-9][0-9]{8}$/D',$number)) $number='+88'.$number;
        if (!preg_match('/^\+8801[3-9][0-9]{8}$/D',$number)) throw new DomainException('Use a Bangladesh mobile number such as +8801712345678.');
        $phones[]=$number;
    }
    if (!$phones) throw new DomainException('At least one mobile number is required.');
    return ['club'=>$club,'uid'=>$uid,'first'=>text('first_name',80),'middle'=>text('middle_name',80,false),'last'=>text('last_name',80),'dob'=>$dob,'phones'=>array_values(array_unique($phones))];
}
function insert_recruit(array $r): void {
    query('INSERT INTO recruitment(club_id,user_id,first_name,middle_name,last_name,dob) VALUES (?,?,?,?,?,?)',[$r['club'],$r['uid'],$r['first'],$r['middle'],$r['last'],$r['dob']]);
    $id=(int)db()->lastInsertId();
    foreach($r['phones'] as $phone) query('INSERT INTO recruitment_mobile(recruitment_id,mobile) VALUES (?,?)',[$id,$phone]);
}
function transaction(callable $fn): void {
    db()->beginTransaction();
    try { $fn(); db()->commit(); } catch(Throwable $e) { if(db()->inTransaction()) db()->rollBack(); throw $e; }
}
