<?php
require_once __DIR__ . '/../includes/layout.php';
$me = require_role('student');
page_start('Scan QR attendance'); ?>
<div class="row justify-content-center"><div class="col-lg-6">
  <div class="card anim-up"><div class="card-body text-center p-4">
    <div id="result" class="d-none"></div>
    <div id="scanArea">
      <span class="badge badge-soft-indigo rounded-pill px-3 py-1 mb-2"><i class="bi bi-shield-check me-1"></i>Live Verification</span>
      <h5 class="fw-bold mb-1">Scan Classroom QR</h5>
      <p class="text-body-secondary small mb-3">Point your camera at the rotating QR code shown by your teacher.</p>
      <div id="reader"></div>
      <div id="camErr" class="alert alert-warning mt-3 d-none"></div>
      <div class="mt-3 d-flex gap-2 justify-content-center flex-wrap">
        <button class="btn btn-primary" id="startCam"><i class="bi bi-camera-video me-1"></i>Start camera</button>
        <label class="btn btn-outline-primary mb-0"><i class="bi bi-image me-1"></i>Upload QR image<input type="file" id="qrFile" accept="image/*" hidden></label>
      </div>
    </div>
  </div></div>
  <p class="small text-body-secondary text-center mt-3">Camera access needs <b>https</b> or <b>localhost</b>. If the camera won't open on your phone, use “Upload QR image” (take a photo of the QR first).</p>
</div></div>
<?php page_end('<script src="'.url('assets/vendor/html5-qrcode.min.js').'"></script><script>
const csrf=document.body.dataset.csrf, api=document.body.dataset.base+"/student/scan_api.php";
const out=document.getElementById("result"), area=document.getElementById("scanArea"), errBox=document.getElementById("camErr");
let scanner=null, busy=false;
const show=(ok,html)=>{out.className="";out.innerHTML=\'<div class="py-3"><i class="bi \'+(ok?"bi-check-circle-fill text-success":"bi-x-circle-fill text-danger")+\'" style="font-size:4rem"></i>\'+html+\'<button class="btn btn-primary mt-3" id="again">\'+(ok?"Done":"Scan again")+\'</button></div>\';area.classList.add("d-none");
  document.getElementById("again").onclick=()=>{if(ok)location.href=document.body.dataset.base+"/student/dashboard.php";else{out.className="d-none";area.classList.remove("d-none");busy=false;}};};
const esc=s=>String(s).replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;"}[c]));
async function submit(text){
  if(busy)return;busy=true;
  try{if(scanner&&scanner.isScanning)await scanner.stop();}catch(e){}
  const f=new FormData();f.append("payload",text);
  try{const r=await(await fetch(api,{method:"POST",body:f,headers:{"X-CSRF-Token":csrf}})).json();
    if(r.ok)show(true,"<h4 class=\\"mt-2\\">Attendance marked!</h4><div>"+esc(r.subject)+" · "+esc(r.session)+"</div><div class=\\"text-body-secondary small\\">"+esc(r.time)+"</div>");
    else show(false,"<h5 class=\\"mt-2\\">Could not mark attendance</h5><div class=\\"text-body-secondary\\">"+esc(r.message)+"</div>");
  }catch(e){show(false,"<h5 class=\\"mt-2\\">Network problem</h5><div class=\\"text-body-secondary\\">Check your connection and try again.</div>");}
}
document.getElementById("startCam").onclick=async()=>{
  errBox.classList.add("d-none");scanner=scanner||new Html5Qrcode("reader");
  try{await scanner.start({facingMode:"environment"},{fps:10,qrbox:{width:240,height:240}},submit,()=>{});}
  catch(e){errBox.textContent="Could not open the camera. Allow camera permission, or use Upload QR image.";errBox.classList.remove("d-none");}
};
document.getElementById("qrFile").onchange=async e=>{
  const file=e.target.files[0];if(!file)return;scanner=scanner||new Html5Qrcode("reader");
  try{const t=await scanner.scanFile(file,false);submit(t);}catch(x){errBox.textContent="No QR code found in that image. Try a clearer photo.";errBox.classList.remove("d-none");}
};
</script>'); ?>
