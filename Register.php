<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>สมัครสมาชิก | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 10px 30px rgba(14,107,102,.10)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 10px 30px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
html{scrollbar-gutter:stable}
body{margin:0;min-height:100vh;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6;display:grid;place-items:center;padding:20px 16px}
h1{font-family:'Prompt','Sarabun',sans-serif;margin:0}
button,input{font:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.card{width:100%;max-width:960px;display:grid;grid-template-columns:1fr 1fr;background:var(--surface);border-radius:32px;box-shadow:var(--shadow);overflow:hidden}
@media(max-width:780px){.card{grid-template-columns:1fr}}
.side{background:var(--brand);color:var(--brand-ink);padding:40px 36px;position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;gap:28px}
.side:after{content:"";position:absolute;right:-70px;bottom:-70px;width:260px;height:260px;border-radius:50%;border:40px solid rgba(255,255,255,.12)}
.logo{width:48px;height:48px;border-radius:15px;background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:26px}
.side h1{font-size:clamp(26px,4vw,36px);font-weight:700;line-height:1.25;margin-top:18px}
.side p{margin:10px 0 0;opacity:.9;max-width:26em}
.perks{list-style:none;margin:0;padding:0;display:grid;gap:8px;position:relative;z-index:1}
.perks li:before{content:"✓";display:inline-grid;place-items:center;width:22px;height:22px;border-radius:50%;background:var(--accent);color:#2B1A00;font-size:13px;font-weight:700;margin-right:10px}
@media(max-width:780px){.perks{display:none}.side{padding:28px 24px}}
.panel{padding:36px}
@media(max-width:780px){.panel{padding:26px 22px}}
.title{font-family:'Prompt','Sarabun',sans-serif;font-size:26px;font-weight:700;color:var(--brand);margin:0 0 20px}
form{display:grid;gap:14px}
label{display:block;font-size:14px;font-weight:600;margin-bottom:4px}
.in{position:relative}
input{width:100%;color:var(--ink);background:var(--bg);border:1.5px solid var(--line);border-radius:14px;padding:12px 14px}
input:focus{outline:3px solid var(--accent);outline-offset:1px;border-color:var(--brand)}
.eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:transparent;padding:6px 10px;cursor:pointer;color:var(--brand);font-weight:600;font-size:14px}
.err{color:var(--danger);font-size:13px;min-height:18px;margin-top:2px}
.msg{border-radius:14px;padding:10px 14px;font-size:14px;min-height:43px;margin-bottom:14px;visibility:hidden}
.msg.show{visibility:visible;background:#FDE7DA;color:var(--danger)}
.msg.ok{background:var(--soft);color:var(--brand)}
.cta{border:0;border-radius:16px;padding:14px;font-family:'Prompt';font-weight:600;font-size:16px;background:var(--accent);color:#2B1A00;cursor:pointer;transition:.15s;margin-top:4px}
.cta:hover{filter:brightness(1.06);transform:translateY(-1px)}
.sw{text-align:center;color:var(--muted);font-size:14px;margin-top:6px}
.sw a{color:var(--brand);font-weight:600;text-decoration:none}
.sw a:hover{text-decoration:underline}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<div class="card">
  <section class="side">
    <div>
      <div class="logo" aria-hidden="true">🩺</div>
      <h1>คลินิกใจดี<br>จองคิวหมอง่าย ไม่ต้องรอนาน</h1>
      <p>สมัครสมาชิกครั้งเดียว แล้วจองนัดหมอได้ทุกเวลา</p>
    </div>
    <ul class="perks">
      <li>เลือกแพทย์ตามสาขาที่ต้องการ</li>
      <li>เห็นเวลาว่างแบบเรียลไทม์</li>
      <li>รับรหัสนัดหมายทันที</li>
    </ul>
  </section>

  <section class="panel">
    <h2 class="title">สมัครสมาชิก</h2>
    <div class="msg" id="msg" role="alert"></div>

    <form id="fReg" novalidate>
      <div><label for="rName">ชื่อ-นามสกุล</label><input id="rName" autocomplete="name" placeholder="เช่น สมชาย ใจดี"><div class="err" id="eRName"></div></div>
      <div><label for="rTel">เบอร์โทรศัพท์</label><input id="rTel" type="tel" inputmode="numeric" maxlength="10" autocomplete="tel" placeholder="08XXXXXXXX"><div class="err" id="eRTel"></div></div>
      <div><label for="rMail">อีเมล</label><input id="rMail" type="email" autocomplete="email" placeholder="you@email.com"><div class="err" id="eRMail"></div></div>
      <div><label for="rPw">รหัสผ่าน (อย่างน้อย 8 ตัวอักษร)</label><div class="in"><input id="rPw" type="password" autocomplete="new-password"><button type="button" class="eye" data-eye="rPw">แสดง</button></div><div class="err" id="eRPw"></div></div>
      <div><label for="rPw2">ยืนยันรหัสผ่าน</label><input id="rPw2" type="password" autocomplete="new-password"><div class="err" id="eRPw2"></div></div>
      <button class="cta" type="submit">สมัครสมาชิก</button>
      <div class="sw">มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></div>
    </form>
  </section>
</div>

<script>
var $=function(i){return document.getElementById(i)};
var NEXT="./";
function load(k,d){try{return JSON.parse(localStorage.getItem(k))||d}catch(e){return d}}
function save(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}}
function post(url,data){
  return fetch(url,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(data)}).then(function(r){
    return r.text().then(function(t){
      try{return JSON.parse(t)}catch(e){
        throw new Error("เรียก "+url+" ได้ HTTP "+r.status+" แต่ตอบกลับไม่ใช่ JSON: "+t.replace(/<[^>]*>/g," ").replace(/\s+/g," ").trim().slice(0,140));
      }
    });
  });
}
var NETERR="เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจสอบว่าเปิด Apache และ MySQL แล้ว";
function show(m,ok){var b=$("msg");b.textContent=m;b.className="msg show"+(ok?" ok":"")}
function clearErr(){document.querySelectorAll(".err").forEach(function(e){e.textContent=""});$("msg").className="msg"}
function enter(u){save("cj_session",{name:u.name,tel:u.tel,email:u.email});location.href=NEXT}

if(load("cj_session",null)){location.replace(NEXT)}

document.addEventListener("click",function(e){
  var y=e.target.closest("[data-eye]");
  if(y){var i=$(y.dataset.eye),h=i.type==="password";i.type=h?"text":"password";y.textContent=h?"ซ่อน":"แสดง"}
});
$("rTel").oninput=function(){this.value=this.value.replace(/\D/g,"")};

$("fReg").addEventListener("submit",function(e){
  e.preventDefault();clearErr();
  var n=$("rName").value.trim(),t=$("rTel").value,m=$("rMail").value.trim().toLowerCase(),p=$("rPw").value,p2=$("rPw2").value,bad=false;
  function f(id,txt){$(id).textContent=txt;bad=true}
  if(n.length<2)f("eRName","กรอกชื่อ-นามสกุล");
  if(!/^0\d{9}$/.test(t))f("eRTel","กรอกเบอร์ 10 หลัก เริ่มด้วย 0");
  if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m))f("eRMail","รูปแบบอีเมลไม่ถูกต้อง");
  if(p.length<8)f("eRPw","รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร");
  if(p2!==p)f("eRPw2","รหัสผ่านไม่ตรงกัน");
  if(bad)return;
  post("register_api.php",{name:n,tel:t,email:m,password:p}).then(function(d){
    if(!d.ok){
      var ids={name:"eRName",tel:"eRTel",email:"eRMail",password:"eRPw"};
      if(d.field&&ids[d.field])$(ids[d.field]).textContent=d.message;else show(d.message);
      return;
    }
    show("สมัครสมาชิกสำเร็จ กำลังพาไปหน้าหลัก",true);setTimeout(function(){enter(d.user)},700);
  }).catch(function(err){show(err&&err.message&&err.message.indexOf("เรียก ")===0?err.message:NETERR)});
});
</script>
</body>
</html>