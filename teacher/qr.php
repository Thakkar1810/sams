<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('teacher'); $tid = $me['pid'];
$assign = teacher_assignments($tid);
$open = q_one("SELECT ses.*, s.name AS subject, d.name AS division FROM attendance_sessions ses JOIN subjects s ON s.id=ses.subject_id LEFT JOIN divisions d ON d.id=ses.division_id
               WHERE ses.teacher_id=? AND ses.status='open' AND ses.method='qr' ORDER BY ses.id DESC LIMIT 1", [$tid]);
$ts = (int)get('ts');
page_start('QR attendance'); ?>
<?php if (!$open): ?>
<div class="row g-3"><div class="col-lg-6"><div class="card h-100"><div class="card-header"><i class="bi bi-qr-code me-2 text-primary"></i>Start a QR attendance session</div>
  <form class="card-body row g-3" id="startForm">
    <div class="col-12"><label class="form-label">Course, semester &amp; subject</label><select name="ts" class="form-select" required><option value="">Select…</option>
      <?php foreach ($assign as $x): ?><option value="<?= $x['id'] ?>" <?= $ts == $x['id'] ? 'selected' : '' ?>><?= e(assignment_label($x)) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Class date</label><input type="date" name="class_date" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="col-6"><label class="form-label">Session</label><input name="session_label" class="form-control" value="Lecture 1" required></div>
    <div class="col-6"><label class="form-label">Session stays open for</label><select name="duration" class="form-select"><?php foreach ([5, 10, 15, 20, 30, 45, 60] as $m): ?><option value="<?= $m ?>" <?= $m == QR_DEFAULT_DURATION ? 'selected' : '' ?>><?= $m ?> minutes</option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">QR changes every</label><select name="interval" class="form-select"><?php foreach ([15, 30, 45, 60] as $m): ?><option value="<?= $m ?>" <?= $m == QR_DEFAULT_INTERVAL ? 'selected' : '' ?>><?= $m ?> seconds</option><?php endforeach; ?></select></div>
    <div class="col-12"><div id="startErr" class="alert alert-danger py-2 d-none"></div><button class="btn btn-primary btn-lg w-100" id="startBtn"><i class="bi bi-qr-code me-2"></i>Generate Live QR Code</button></div>
  </form></div></div>
  <div class="col-lg-6"><div class="card card-body h-100 justify-content-center">
    <div class="d-flex align-items-center gap-2 mb-3"><span class="badge badge-soft-teal rounded-pill px-3 py-1">Anti-Proxy Security</span></div>
    <h5 class="fw-bold mb-3">How live rotating QR works</h5>
    <ol class="text-body-secondary mb-0 d-grid gap-2">
      <li>Generate the QR and project it on the classroom screen.</li>
      <li>Students open <i>Scan QR attendance</i> in their SAMS account and scan it.</li>
      <li>The SHA-256 token rotates every few seconds, making screenshots useless.</li>
      <li>Close the session when done – students who did not scan are marked Absent.</li>
    </ol>
  </div></div></div>
<?php else: ?>
<div class="row g-3" id="live" data-session="<?= (int)$open['id'] ?>" data-interval="<?= (int)$open['qr_interval'] ?>">
  <div class="col-lg-6"><div class="card text-center h-100"><div class="card-body py-4">
    <span class="live-pill mb-2"><span class="live-dot"></span>Live · Rotating QR</span>
    <h4 class="fw-bold mb-1"><?= e($open['subject']) ?></h4>
    <div class="text-body-secondary small mb-3"><?= e(date('d M Y', strtotime($open['class_date']))) ?> · <?= e($open['session_label']) ?> · Div <?= e((isset($open['division']) ? $open['division'] : 'All')) ?></div>
    <div class="qr-stage"><div class="qr-box"><div id="qrcode" style="width:260px;height:260px"></div></div></div>
    <div class="mt-3"><span class="badge badge-soft-indigo fs-6 px-3 py-2 rounded-pill" id="rot">Code refreshes in –</span></div>
    <div class="rot-track"><div class="rot-fill" id="rotBar"></div></div>
    <div class="small text-body-secondary mt-3">Session closes automatically in <b id="left">–</b></div>
    <button class="btn btn-danger mt-3" id="closeBtn"><i class="bi bi-stop-circle me-1"></i>Close session</button>
  </div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-people me-2 text-primary"></i>Scanned so far</span><span class="badge text-bg-success fs-6" id="cnt">0 / 0</span></div>
    <div class="table-responsive" style="max-height:520px"><table class="table table-sm align-middle mb-0"><tbody id="list"><tr><td class="text-center text-body-secondary py-5">Waiting for students to scan…</td></tr></tbody></table></div></div></div>
</div>
<?php endif;
$js = '<script src="'.url('assets/vendor/qrcode.min.js').'"></script><script>
const csrf=document.body.dataset.csrf, api=document.body.dataset.base+"/teacher/qr_api.php";
const post=async(data)=>{const f=new FormData();for(const k in data)f.append(k,data[k]);const r=await fetch(api,{method:"POST",body:f,headers:{"X-CSRF-Token":csrf}});return r.json();};
const sf=document.getElementById("startForm");
if(sf)sf.addEventListener("submit",async e=>{e.preventDefault();const b=document.getElementById("startBtn"),er=document.getElementById("startErr");b.disabled=true;er.classList.add("d-none");
  const d=Object.fromEntries(new FormData(sf));d.action="start";const r=await post(d);if(r.ok)location.reload();else{er.textContent=r.message;er.classList.remove("d-none");b.disabled=false;}});
const live=document.getElementById("live");
if(live){
  const sid=live.dataset.session,iv=+live.dataset.interval;let qr=null,next=0,ended=false;
  const draw=t=>{const p=JSON.stringify({s:+sid,t:t});if(!qr)qr=new QRCode(document.getElementById("qrcode"),{text:p,width:260,height:260,correctLevel:QRCode.CorrectLevel.M});else{qr.clear();qr.makeCode(p);}};
  const refresh=async()=>{const r=await post({action:"refresh",session_id:sid});if(r.ok){draw(r.token);next=Date.now()+iv*1000;}else if(r.closed){ended=true;location.reload();}};
  const status=async()=>{const r=await post({action:"status",session_id:sid});if(!r.ok)return;
    if(r.status!=="open"){location.href=document.body.dataset.base+"/teacher/records.php?session="+sid;return;}
    document.getElementById("cnt").textContent=r.present+" / "+r.total;
    const m=Math.floor(r.seconds_left/60),s=r.seconds_left%60;document.getElementById("left").textContent=m+"m "+String(s).padStart(2,"0")+"s";
    document.getElementById("list").innerHTML=r.students.length?r.students.map(x=>"<tr><td><b>"+x.enr+"</b></td><td>"+x.name.replace(/</g,"&lt;")+"</td><td class=\"text-end small text-body-secondary\">"+x.time+"</td></tr>").join(""):"<tr><td class=\"text-center text-body-secondary py-5\">Waiting for students to scan…</td></tr>";};
  refresh();status();
  setInterval(()=>{if(ended)return;const rem=Math.max(0,next-Date.now());const s=Math.ceil(rem/1000);document.getElementById("rot").textContent="Code refreshes in "+s+"s";const bar=document.getElementById("rotBar");if(bar&&iv>0)bar.style.width=Math.max(0,Math.min(100,(rem/(iv*1000))*100))+"%";if(s===0&&Date.now()>next)refresh();},250);
  setInterval(status,3000);
  document.getElementById("closeBtn").onclick=async()=>{if(!confirm("Close the session? Students who have not scanned will be marked Absent."))return;ended=true;await post({action:"close",session_id:sid});location.href=document.body.dataset.base+"/teacher/records.php?session="+sid;};
}
</script>';
page_end($js); ?>
