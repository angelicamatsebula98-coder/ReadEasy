<?php
require __DIR__.'/session_bootstrap.php';
require __DIR__.'/config.php';
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function go(string $url): never { header('Location: '.$url); exit; }
$pdo = null; $dbError = '';
$requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$isLocalHost = (bool)preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $requestHost);
try { $pdo = db(); }
catch (Throwable $ex) {
  $pdo = null;
  $dbError = $isLocalHost
    ? 'The local preview cannot connect to MySQL. Start MySQL in XAMPP. For a first local setup, create the readeasy database and import database/schema.sql. This is separate from your live InfinityFree database.'
    : 'ReadEasy could not connect to its hosted database. Check the hosting database settings in config.local.php.';
}
if ($pdo) {
  try { $pdo->query('SELECT id FROM users LIMIT 0'); $pdo->query('SELECT id FROM notes LIMIT 0'); }
  catch (Throwable $ex) {
    $pdo = null;
    $dbError = $isLocalHost
      ? 'MySQL is running, but the local ReadEasy tables are missing. Import database/schema.sql into the readeasy database. This will not affect the live site.'
      : 'The hosted database is reachable, but the ReadEasy tables are missing. Import database/schema-hosted.sql into the selected database without dropping existing tables.';
  }
}
$notice=$_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD']==='POST' && !$dbError) {
  if (!hash_equals(csrf(), $_POST['csrf'] ?? '')) { http_response_code(400); exit('Invalid request token. Refresh and try again.'); }
  $action=$_POST['action'] ?? '';
  try {
    if ($action==='register') {
      $name=trim($_POST['name'] ?? ''); $email=strtolower(trim($_POST['email'] ?? '')); $password=$_POST['password'] ?? ''; $type=$_POST['reader_type'] ?? 'Independent reader';
      if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) throw new RuntimeException('Enter your name, a valid email, and a password with at least 8 characters.');
      if (!in_array($type,['College student','Independent reader'],true)) $type='Independent reader';
      $q=$pdo->prepare('INSERT INTO users(display_name,email,password_hash,reader_type) VALUES(?,?,?,?)'); $q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$type]);
      session_regenerate_id(true); $_SESSION['user_id']=(int)$pdo->lastInsertId(); $_SESSION['user_name']=$name; go('app.php');
    }
    if ($action==='login') {
      $q=$pdo->prepare('SELECT id,display_name,password_hash FROM users WHERE email=?'); $q->execute([strtolower(trim($_POST['email'] ?? ''))]); $u=$q->fetch();
      if (!$u || !password_verify($_POST['password'] ?? '',$u['password_hash'])) throw new RuntimeException('Email or password was not recognized.');
      session_regenerate_id(true); $_SESSION['user_id']=(int)$u['id']; $_SESSION['user_name']=$u['display_name']; go('app.php');
    }
    if ($action==='logout') { $_SESSION=[]; session_destroy(); go('app.php'); }
    if (empty($_SESSION['user_id'])) go('app.php');
    $uid=(int)$_SESSION['user_id'];
    if ($action==='save') {
      $id=(int)($_POST['note_id'] ?? 0); $title=trim($_POST['title'] ?? ''); $folder=trim($_POST['folder'] ?? ''); $body=trim($_POST['body'] ?? ''); $file=trim($_POST['source_filename'] ?? '');
      if ($title==='' || $body==='') throw new RuntimeException('Add a title and some text before saving.');
      if (strlen($title)>180 || strlen($folder)>120 || strlen($body)>1500000) throw new RuntimeException('This note is too long. Please keep it under 1.5 MB of text.');
      if ($folder==='') $folder='My notes';
      if ($id) { $q=$pdo->prepare('UPDATE notes SET title=?,folder_name=?,source_filename=?,body=? WHERE id=? AND user_id=?'); $q->execute([$title,$folder,$file ?: null,$body,$id,$uid]); }
      else { $q=$pdo->prepare('INSERT INTO notes(user_id,title,folder_name,source_filename,body) VALUES(?,?,?,?,?)'); $q->execute([$uid,$title,$folder,$file ?: null,$body]); }
      go('app.php?note='.($id ?: $pdo->lastInsertId()).'&saved=1');
    }
    if ($action==='delete') { $q=$pdo->prepare('DELETE FROM notes WHERE id=? AND user_id=?'); $q->execute([(int)($_POST['note_id'] ?? 0),$uid]); go('app.php'); }
  } catch (PDOException $ex) { $_SESSION['flash']=$ex->getCode()==='23000' ? 'That email is already registered.' : 'Could not complete this. Check the database setup and try again.'; go($action==='register'?'register.php':($action==='login'?'login.php':'app.php')); }
    catch (RuntimeException $ex) { $_SESSION['flash']=$ex->getMessage(); go($action==='register'?'register.php':($action==='login'?'login.php':'app.php')); }
}
$loggedIn=!empty($_SESSION['user_id']); $uid=$loggedIn?(int)$_SESSION['user_id']:0; $notes=[]; $folders=[]; $current=null;
if ($loggedIn && $pdo) {
  $q=$pdo->prepare('SELECT id,title,folder_name,source_filename,body,updated_at FROM notes WHERE user_id=? ORDER BY folder_name,title'); $q->execute([$uid]); $notes=$q->fetchAll();
  foreach($notes as $n) $folders[$n['folder_name']]=true;
  if (isset($_GET['note'])) { $q=$pdo->prepare('SELECT * FROM notes WHERE id=? AND user_id=?'); $q->execute([(int)$_GET['note'],$uid]); $current=$q->fetch() ?: null; }
  if (isset($_GET['saved'])) $notice='Note saved to your library.';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $loggedIn?'My library':'Join ReadEasy' ?> — ReadEasy</title><link rel="stylesheet" href="assets/css/style.css"><script src="assets/js/library.js" defer></script><script src="assets/js/nav.js" defer></script><style>
.account-wrap{max-width:1120px;margin:36px auto 70px;padding:0 20px}.account-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}.account-head h1{font:700 34px var(--display);margin:8px 0}.auth-card,.library-card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:24px}.auth-card{max-width:520px;margin:35px auto}.auth-card h1{font:700 30px var(--display);margin:8px 0}.auth-tabs{display:flex;gap:8px;margin:20px 0}.auth-tabs button,.secondary{border:1px solid #cfdacf;background:#fff;border-radius:8px;padding:10px 14px;font-weight:700;color:#236454;cursor:pointer}.auth-tabs button.active{background:#236454;color:white}.form-grid{display:grid;gap:13px}.field{display:grid;gap:6px}.field label{font-size:14px;font-weight:700}.field input,.field select,.note-input{width:100%;border:1px solid #dcc99f;border-radius:8px;padding:12px;font:16px var(--body);color:#17251f;background:#fff}.hint,.meta{color:#526358;font-size:13px}.alert{padding:12px 14px;border-radius:8px;background:#fff0c2;color:#493400;margin:12px 0}.library-layout{display:grid;grid-template-columns:300px 1fr;gap:16px}.saved-list{display:grid;gap:8px;margin-top:14px}.folder-heading{font-weight:700;color:#176b49;margin:14px 0 4px}.note-link{display:block;padding:10px;border-radius:8px;background:#f8f5eb;border:1px solid #eadfca}.note-link:hover{background:#f3eddc}.note-link strong,.note-link small{display:block}.note-link small{margin-top:4px;color:#596c60}.note-actions{display:flex;justify-content:space-between;align-items:center;gap:10px}.reader-tools{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.reader-preview{background:#fff2c9;border-radius:10px;padding:20px;min-height:180px;white-space:pre-wrap;font-size:22px;line-height:1.9;color:#17251f;max-width:100%;overflow-wrap:anywhere}.reader-preview[data-theme=blue]{background:#dff3ff}.reader-preview[data-theme=lilac]{background:#eee4ff}.reader-preview[data-theme=white]{background:white}.reader-preview.focus p{opacity:.25}.reader-preview.focus p.current{opacity:1;background:#ffdc67}.upload-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.btn-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:13px}.danger{color:#8c271e;border-color:#e2b9b3}.top-link{white-space:nowrap}@media(max-width:780px){.library-layout{grid-template-columns:1fr}.account-wrap{margin-top:24px}.auth-card,.library-card{padding:18px}.reader-preview{font-size:18px;line-height:1.7;padding:14px;max-height:55svh;overflow:auto;overscroll-behavior:contain}}
@media(max-width:620px){.account-wrap{padding:0 12px}.account-head h1{font-size:clamp(25px,7vw,32px);line-height:1.18;letter-spacing:-.6px}.library-layout,.library-card,.library-card form,.form-grid,.field{min-width:0;max-width:100%}.library-card{padding:14px}.reader-preview{font-size:18px;line-height:1.7;padding:14px;max-height:55svh;overflow:auto;overscroll-behavior:contain;overflow-wrap:anywhere}#note-body{min-height:150px;max-height:38svh;resize:vertical}#source-file{max-width:100%;font-size:13px}.reader-tools .field{flex:1 1 42%;min-width:120px}.reader-tools button,.reader-tools select{min-height:42px}.btn-row>.button{flex:1 1 100%;justify-content:center;min-height:44px}}</style></head><body><header class="topbar"><a class="brand" href="index.html"><span class="mark">r</span><span>read<span class="soft">easy</span></span></a><nav id="primary-nav"><a href="index.html">Home</a><a href="audiobooks.html">Audiobooks</a><a class="active" href="app.php">My library</a></nav><button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">Menu</button><?php if($loggedIn): ?><form method="post" style="margin:0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="top-link" name="action" value="logout">Sign out · <?=e($_SESSION['user_name'])?></button></form><?php else: ?><a class="top-link" href="login.php">Sign in</a><?php endif; ?></header>
<main class="account-wrap"><div class="account-head"><div><div class="eyebrow"><i></i><?= $loggedIn?'Your private library':'Reading support for everyone' ?></div><h1><?= $loggedIn?'Welcome, '.e($_SESSION['user_name']):'A reading space that feels like yours.' ?></h1><p class="hint"><?= $loggedIn?'Save notes in folders and return to them whenever you need.':'For college students and independent readers. No student email or diagnosis is required.' ?></p></div></div>
<?php if($dbError): ?><div class="alert"><?=e($dbError)?></div><?php endif; ?><?php if($notice): ?><div class="alert" role="status"><?=e($notice)?></div><?php endif; ?>
<?php if(!$loggedIn): ?><section class="auth-card" id="account"><h2>Choose how to continue</h2><p class="hint">Sign in to your library or create a free account to save notes and folders.</p><div class="form-grid"><a class="button" href="login.php">Sign in <span>→</span></a><a class="secondary" href="register.php">Create account</a></div></section><?php else: ?>
<div class="library-layout"><aside class="library-card"><h2>My folders</h2><p class="hint">Use the same folder name for notes from one module or topic.</p><a class="note-link" href="app.php"><strong>＋ New note</strong><small>Start a page for reading</small></a><div class="saved-list"><?php if(!$notes): ?><p class="hint">Your saved notes will appear here.</p><?php else: $last=''; foreach($notes as $n): if($last!==$n['folder_name']): $last=$n['folder_name']; ?><div class="folder-heading">📁 <?=e($last)?></div><?php endif; ?><a class="note-link" href="app.php?note=<?=(int)$n['id']?>"><strong><?=e($n['title'])?></strong><small><?=e($n['source_filename'] ?: date('M j, Y',strtotime($n['updated_at'])))?></small></a><?php endforeach; endif; ?></div></aside>
<section class="library-card"><h2><?= $current?'Open a saved note':'Add lecture notes or a PDF' ?></h2><p class="hint">Plain text and PDF files are supported. PDF text is extracted in your browser before saving.</p><form method="post" enctype="application/x-www-form-urlencoded" id="note-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="note_id" value="<?= (int)($current['id']??0) ?>"><input type="hidden" name="source_filename" id="source-filename" value="<?=e($current['source_filename']??'')?>"><div class="form-grid"><div class="field"><label for="note-title">Note title</label><input class="note-input" id="note-title" name="title" value="<?=e($current['title']??'')?>" placeholder="e.g. Week 3: Cell Biology" required></div><div class="field"><label for="folder-name">Folder or module</label><input class="note-input" id="folder-name" name="folder" list="folders" value="<?=e($current['folder_name']??'')?>" placeholder="e.g. Biology 101"><datalist id="folders"><?php foreach(array_keys($folders) as $f): ?><option value="<?=e($f)?>"><?php endforeach; ?></datalist></div><div class="upload-row"><label class="secondary" for="source-file">＋ Add PDF or .txt</label><input id="source-file" type="file" accept="application/pdf,.pdf,text/plain,.txt"><span class="hint" id="file-status">Files stay on this device until you save the extracted text.</span></div><div class="field"><label for="note-body">Note text</label><textarea class="note-input" id="note-body" name="body" rows="9" placeholder="Paste notes here or add a PDF above…" required><?=e($current['body']??'')?></textarea></div><div class="reader-tools"><label class="field">Text size <input id="reader-size" type="range" min="18" max="32" value="22"></label><label class="field">Spacing <input id="reader-spacing" type="range" min="1.5" max="2.5" step=".1" value="1.9"></label><label class="field">Page color <select id="reader-color"><option value="cream">Soft cream</option><option value="blue">Bright blue</option><option value="lilac">Lilac</option><option value="white">White</option></select></label><button type="button" class="secondary" id="focus-toggle">Focus mode</button><button type="button" class="secondary" id="read-aloud">🔊 Read aloud</button><button type="button" class="secondary" id="stop-reading">Stop</button></div><div class="reader-preview" id="preview" data-theme="cream" aria-live="polite">Your formatted reading preview will appear here.</div><div class="btn-row"><button class="button" type="submit">Save note to my library <span>✓</span></button><?php if($current): ?><a class="secondary" href="app.php">New note</a><?php endif; ?></div></div></form>
<?php if($current): ?><form method="post" class="btn-row" onsubmit="return confirm('Delete this saved note?')"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="note_id" value="<?=(int)$current['id']?>"><button class="secondary danger" type="submit">Delete this note</button></form><?php endif; ?></section></div>
<?php endif; ?></main><footer><a class="brand" href="index.html"><span class="mark">r</span><span>read<span class="soft">easy</span></span></a><span>Your notes are private to your account.</span><a href="index.html">Back to ReadEasy ↑</a></footer></body></html>




