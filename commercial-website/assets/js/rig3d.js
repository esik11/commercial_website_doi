// DOi PC hero: realistic 3D gaming rig (Three.js r128). Falls back to the CSS rig if WebGL/Three is unavailable.
//
// REAL-WORLD SCALE: 1 scene unit = 120 mm.
//   Case   = 192 x 408 x 396 mm mATX mid-tower, tempered-glass side on the LEFT as seen from the front (retail layout)
//   Board  = 244 x 244 mm micro-ATX (AM4 / A520M), I/O at the rear, PCIe slots at the bottom
//   GPU    = seated in the top PCIe x16 slot, horizontal, fans facing the PSU shroud, power plug on the glass-side edge
// Rig axes: -x = glass side, +x = motherboard tray, +z = front, -z = rear, +y = up.
(function(){
const stageEl=document.getElementById('rigStage');
// The static CSS rig is only a FALLBACK now (no WebGL / slow phone / script failed). While loading, the stage shows a light poster instead.
const showFallback=()=>{if(stageEl)stageEl.classList.remove('is-loading');};
const SHOW_GPU=true; // set to false for APU-only sets (e.g. Ryzen 7 5700G with no graphics card)

async function init(){
const stage=document.getElementById('rigStage'),specs=document.getElementById('rigSpecs');
if(!stage||!window.THREE){showFallback();return;}
const T=THREE,PI=Math.PI,reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;
const tick=()=>new Promise(r=>setTimeout(r,24));
let renderer;
try{renderer=new T.WebGLRenderer({antialias:true,alpha:true,powerPreference:'high-performance'});}catch(e){showFallback();return;}
try{
let PR=Math.min(devicePixelRatio||1,innerWidth<768?1.25:1.5);renderer.setPixelRatio(PR);
renderer.setClearColor(0x000000,0);
renderer.outputEncoding=T.sRGBEncoding;renderer.toneMapping=T.ACESFilmicToneMapping;renderer.toneMappingExposure=.88;
const cv=renderer.domElement;cv.setAttribute('aria-hidden','true');stage.prepend(cv);

const scene=new T.Scene(),camera=new T.PerspectiveCamera(42,1,.1,60);
const BASE=7.5,LOOK=new T.Vector3(0,2.0,0);let camZ=BASE,camZt=BASE;

/* ---- environment (soft-boxes) so glass and metal have something to reflect ---- */
const env=new T.Scene();
[[6,3,0xffffff,3.2,[0,6,5],[-.9,0,0]],[3,5,0xbfffa0,2.2,[-6,2,2],[0,1.2,0]],[3,5,0xff3a55,.7,[6,1,-3],[0,-1.2,0]],[8,2,0xffffff,1.2,[0,-3,6],[.6,0,0]]].forEach(([w,h,c,i,p,r])=>{
  const m=new T.Mesh(new T.PlaneGeometry(w,h),new T.MeshBasicMaterial({color:new T.Color(c).multiplyScalar(i),side:T.DoubleSide}));
  m.position.set(...p);m.rotation.set(...r);env.add(m);});
scene.environment=new T.PMREMGenerator(renderer).fromScene(env,.03).texture;

/* ---- helpers ---- */
const tex=(w,h,draw)=>{const c=document.createElement('canvas');c.width=w;c.height=h;draw(c.getContext('2d'),w,h);const t=new T.CanvasTexture(c);t.encoding=T.sRGBEncoding;t.anisotropy=4;return t;};
const std=(o)=>new T.MeshStandardMaterial(o);
const metal=std({color:0x2b312e,metalness:.8,roughness:.42});
const steel=std({color:0x15181a,metalness:.3,roughness:.6,envMapIntensity:.4});      // powder-coated chassis steel
const trim=std({color:0x0d1011,metalness:.15,roughness:.5,envMapIntensity:.5});      // bezel / fan-frame plastic
const plastic=std({color:0x101312,metalness:.15,roughness:.55,envMapIntensity:.6});
const rubber=std({color:0x050505,roughness:.55,metalness:.1});
const neon=new T.MeshBasicMaterial({color:0x7ED13B,toneMapped:false});
const box=(w,h,d,m,x=0,y=0,z=0,p)=>{const o=new T.Mesh(new T.BoxGeometry(w,h,d),m);o.position.set(x,y,z);(p||rig).add(o);return o;};
// rounded box: a = size along x, b = along y, c = along z; corners are rounded in the y-z plane
const rbox=(a,b,c,r,m,x=0,y=0,z=0,p)=>{const hw=c/2,hh=b/2;r=Math.min(r,hw,hh);const s=new T.Shape();s.moveTo(-hw+r,-hh);s.lineTo(hw-r,-hh);s.quadraticCurveTo(hw,-hh,hw,-hh+r);s.lineTo(hw,hh-r);s.quadraticCurveTo(hw,hh,hw-r,hh);s.lineTo(-hw+r,hh);s.quadraticCurveTo(-hw,hh,-hw,hh-r);s.lineTo(-hw,-hh+r);s.quadraticCurveTo(-hw,-hh,-hw+r,-hh);
  const g=new T.ExtrudeGeometry(s,{depth:a-.024,bevelEnabled:true,bevelThickness:.012,bevelSize:.012,bevelSegments:2,curveSegments:6});g.translate(0,0,-(a-.024)/2);g.rotateY(PI/2);const o=new T.Mesh(g,m);o.position.set(x,y,z);(p||rig).add(o);return o;};
const brandText=(g,w,h,k=.62,parts)=>{const s=h*k;g.font='800 '+s+'px "Bricolage Grotesque",Arial Black,sans-serif';g.textBaseline='middle';
  parts=parts||[['D','#ee2b34'],['Oi','#2f5bff'],[' PC','#7ED13B']];let tw=parts.reduce((a,p)=>a+g.measureText(p[0]).width,0),x=(w-tw)/2;
  parts.forEach(p=>{g.fillStyle=p[1];g.fillText(p[0],x,h/2);x+=g.measureText(p[0]).width;});};
// sleeved cable bundle: n parallel tubes following pts, spread by off (per-tube offset)
const sleeveW=std({color:0xd4d8d5,roughness:.8,metalness:0});   // white braided sleeving
const sleeve=(pts,n,off,r,mat)=>{for(let i=0;i<n;i++){const k=i-(n-1)/2;
  const c=new T.CatmullRomCurve3(pts.map(q=>new T.Vector3(q[0]+off[0]*k,q[1]+off[1]*k,q[2]+off[2]*k)));
  rig.add(new T.Mesh(new T.TubeGeometry(c,40,r,6),mat||rubber));}};

const spinner=new T.Group(),rig=new T.Group();spinner.add(rig);scene.add(spinner);
const W=1.6,H=3.4,D=3.3,U=120;rig.position.y=H/2+.30;
const fans=[];

/* ---- fans: square frame, 9 curved blades merged into ONE mesh, hub, RGB ring that chases around (vertex colours) ---- */
const bladeMat=std({color:0x12171a,metalness:.2,roughness:.6});
const bladesGeo=(()=>{const s=new T.Shape(),w=.42;s.moveTo(0,-w*.5);s.bezierCurveTo(.4,-w*.95,.8,-w*.55,1,-w*.12);s.lineTo(1,w*.4);s.bezierCurveTo(.7,w*1.0,.3,w*.8,0,w*.5);s.closePath();
  const base=new T.ExtrudeGeometry(s,{depth:.03,bevelEnabled:false,curveSegments:8}),parts=[];
  for(let i=0;i<9;i++){const m=new T.Matrix4().makeRotationZ(i/9*PI*2).multiply(new T.Matrix4().makeTranslation(.1/.36,0,0)).multiply(new T.Matrix4().makeRotationX(.5));
    const g=base.clone().applyMatrix4(m);parts.push(g.index?g.toNonIndexed():g);}
  const cat=(k)=>{const a=parts.map(g=>g.attributes[k].array),r=new Float32Array(a.reduce((n,x)=>n+x.length,0));let o=0;a.forEach(x=>{r.set(x,o);o+=x.length;});return new T.BufferAttribute(r,3);};
  const geo=new T.BufferGeometry();geo.setAttribute('position',cat('position'));geo.setAttribute('normal',cat('normal'));return geo;})();
const frameCache={};
function frameGeo(d){if(frameCache[d])return frameCache[d];
  const s=new T.Shape(),h=d/2,r=d*.09;
  s.moveTo(-h+r,-h);s.lineTo(h-r,-h);s.quadraticCurveTo(h,-h,h,-h+r);s.lineTo(h,h-r);s.quadraticCurveTo(h,h,h-r,h);s.lineTo(-h+r,h);s.quadraticCurveTo(-h,h,-h,h-r);s.lineTo(-h,-h+r);s.quadraticCurveTo(-h,-h,-h+r,-h);
  const hole=new T.Path();hole.absarc(0,0,d*.485,0,PI*2,true);s.holes.push(hole);
  const geo=new T.ExtrudeGeometry(s,{depth:d*.2,bevelEnabled:false,curveSegments:32});geo.translate(0,0,-d*.1);return frameCache[d]=geo;}
const ringMats={solid:new T.MeshBasicMaterial({vertexColors:true,toneMapped:false}),glow:new T.MeshBasicMaterial({vertexColors:true,toneMapped:false,transparent:true,opacity:.22,blending:T.AdditiveBlending,depthWrite:false})};
const ringCache={};
function ringGeos(d){if(ringCache[d])return ringCache[d];
  const mk=(r,tube)=>{const geo=new T.TorusGeometry(r,tube,10,64),p=geo.attributes.position,col=[],c=new T.Color();
    for(let i=0;i<p.count;i++){c.setHSL((Math.atan2(p.getY(i),p.getX(i))/(2*PI)+1)%1,1,.55);col.push(c.r,c.g,c.b);}
    geo.setAttribute('color',new T.Float32BufferAttribute(col,3));return geo;};
  return ringCache[d]=[mk(d*.47,d*.022),mk(d*.47,d*.07)];}
function makeFan(d,speed=3,o={}){
  const g=new T.Group(),spin=new T.Group(),ringG=new T.Group(),rg=ringGeos(d);
  ringG.add(new T.Mesh(rg[0],ringMats.solid),new T.Mesh(rg[1],ringMats.glow));g.add(ringG);
  if(o.frame!==false)g.add(new T.Mesh(frameGeo(d),trim));
  if(o.blades!==false){
    const bl=new T.Mesh(bladesGeo,bladeMat);bl.scale.setScalar(d*.36);spin.add(bl);
    const hub=new T.Mesh(new T.CylinderGeometry(d*.13,d*.13,d*.05,24),plastic);hub.rotation.x=PI/2;spin.add(hub);
    const lit=new T.Mesh(new T.CircleGeometry(d*.07,20),neon);lit.position.z=d*.03;spin.add(lit);
    g.add(spin);}
  fans.push({spin:o.blades!==false?spin:null,ringG,speed});return g;}

await tick();
/* ======================= TEXTURES ======================= */
// -- front mesh (hex-staggered perforations) --
const holes=tex(128,128,(g,w,h)=>{g.fillStyle='#fff';g.fillRect(0,0,w,h);g.fillStyle='#000';
  const cw=w/6,rh=h/5,Rx=cw/1.5*.76,Ry=rh/1.732*.76;                                          // honeycomb that tiles seamlessly
  for(let c=0;c<6;c++)for(let r=0;r<5;r++)for(const dx of[-w,0,w])for(const dy of[-h,0,h]){const cx=c*cw+dx,cy=r*rh+(c%2?rh/2:0)+dy;if(cx<-20||cx>w+20||cy<-20||cy>h+20)continue;
    g.beginPath();for(let k=0;k<6;k++){const a=k*PI/3;g.lineTo(cx+Math.cos(a)*Rx,cy+Math.sin(a)*Ry);}g.closePath();g.fill();}});
holes.wrapS=holes.wrapT=T.RepeatWrapping;holes.repeat.set(4,9.3);

// -- rear panel: colour + alpha (the exhaust-fan opening is a real hole) --
const K=320,RW=W*K,RH=H*K,rx=x=>(W/2-x)*K,ry=y=>(H/2-y)*K;   // world (x,y) -> pixel, viewed from behind
const SLOT_Y=k=>1.07-(167+20.32*k)/U;                         // PCIe bracket centres (match the board slots)
const FAN_X=-.2,FAN_Y=1.08;
function drawRear(g,A){
  const rect=(x0,x1,y0,y1,c)=>{g.fillStyle=c;g.fillRect(rx(x1),ry(y1),(x1-x0)*K,(y1-y0)*K);};
  g.fillStyle=A?'#fff':'#171b1d';g.fillRect(0,0,RW,RH);
  // exhaust fan opening with ring grille
  const fx=rx(FAN_X),fy=ry(FAN_Y);
  if(A){g.fillStyle='#000';g.beginPath();g.arc(fx,fy,.44*K,0,PI*2);g.fill();}
  g.strokeStyle=A?'#fff':'#0f1213';g.fillStyle=A?'#fff':'#0f1213';
  [.12,.26,.38].forEach(r=>{g.lineWidth=5;g.beginPath();g.arc(fx,fy,r*K,0,PI*2);g.stroke();});
  g.lineWidth=6;for(let i=0;i<4;i++){const a=i*PI/4,c=Math.cos(a)*.44*K,s=Math.sin(a)*.44*K;g.beginPath();g.moveTo(fx+c,fy+s);g.lineTo(fx-c,fy-s);g.stroke();}
  g.beginPath();g.arc(fx,fy,.07*K,0,PI*2);g.fill();
  if(A)return;
  // I/O shield (vertical strip beside the fan, ports as the board presents them)
  rect(.32,.70,-.213,1.037,'#0a0c0d');g.strokeStyle='#2a3033';g.lineWidth=2;g.strokeRect(rx(.70),ry(1.037),.38*K,1.25*K);
  const sx=rx(.70),sy=ry(1.037),pr=(x,y,w,h,c1,c2)=>{g.fillStyle=c1;g.fillRect(sx+x,sy+y,w,h);g.fillStyle=c2;g.fillRect(sx+x+3,sy+y+3,w-6,h-6);};
  g.fillStyle='#6b46a8';g.beginPath();g.arc(sx+60,sy+26,13,0,PI*2);g.fill();g.fillStyle='#050607';g.beginPath();g.arc(sx+60,sy+26,7,0,PI*2);g.fill();
  pr(30,58,26,36,'#2b2f31','#050607');pr(64,58,26,36,'#2b2f31','#050607');
  pr(46,104,28,44,'#3a4043','#050607');pr(46,156,28,40,'#3a4043','#050607');
  pr(16,206,48,44,'#6b7378','#0b0d0e');g.fillStyle='#2fd05a';g.fillRect(sx+20,sy+210,6,4);g.fillStyle='#f0b429';g.fillRect(sx+54,sy+210,6,4);pr(70,206,26,44,'#1d3f8a','#05070a');pr(98,206,18,44,'#1d3f8a','#05070a');
  pr(30,264,26,36,'#1d3f8a','#05070a');pr(64,264,26,36,'#1d3f8a','#05070a');
  [['#33c15a',330],['#3a78ff',358],['#e84bb0',386]].forEach(a=>{g.fillStyle='#2a2f31';g.beginPath();g.arc(sx+60,sy+a[1],12,0,PI*2);g.fill();g.fillStyle=a[0];g.beginPath();g.arc(sx+60,sy+a[1],9,0,PI*2);g.fill();g.fillStyle='#050607';g.beginPath();g.arc(sx+60,sy+a[1],4,0,PI*2);g.fill();});
  // expansion slots: 4 x mATX. Slots 1-2 carry the GPU bracket when a card is fitted
  for(let k=0;k<4;k++){const yc=SLOT_Y(k);rect(-.37,.55,yc-.0847,yc+.0847,'#0d1011');g.fillStyle='#030404';for(let i=0;i<9;i++)g.fillRect(rx(.5)+i*(.9*K/9),ry(yc+.05),9,.1*K);}
  if(SHOW_GPU){const y0=SLOT_Y(1)-.0847,y1=SLOT_Y(0)+.0847;rect(-.37,.55,y0,y1,'#a9afab');rect(-.37,.55,y1-.012,y1,'#d6dad7');
    const pc=(x,w)=>{const yc=(y0+y1)/2;g.fillStyle='#2a2f2d';g.fillRect(rx(x+w/2),ry(yc+.05),w*K,.1*K);g.fillStyle='#050606';g.fillRect(rx(x+w/2)+3,ry(yc+.05)+3,w*K-6,.1*K-6);};
    pc(.40,.15);pc(.21,.15);pc(.02,.15);pc(-.2,.19);
    g.fillStyle='#6f7673';for(let i=0;i<7;i++)g.fillRect(rx(-.28)+i*8,ry((y0+y1)/2+.12),4,.24*K);}
  // PSU rear: perforated plate, C14 inlet, rocker switch, label
  rect(-.65,.65,-1.63,-1.03,'#090b0c');g.fillStyle='#232829';for(let y=0;y<26;y++)for(let x=0;x<34;x++){g.beginPath();g.arc(rx(.2)+x*8.2+(y%2)*4,ry(-1.06)+y*6.5+8,2.2,0,PI*2);g.fill();}
  rect(-.62,-.3,-1.6,-1.06,'#090b0c');g.fillStyle='#232829';for(let y=0;y<24;y++)for(let x=0;x<33;x++){g.beginPath();g.arc(rx(-.3)+x*8.2+(y%2)*4,ry(-1.06)+y*6.5+8,2.2,0,PI*2);g.fill();}
  rect(.12,.58,-1.52,-1.14,'#0d1011');rect(.34,.54,-1.46,-1.2,'#c5c9c6');rect(.37,.51,-1.43,-1.23,'#07090a');g.fillStyle='#c5c9c6';[[.41,-1.33],[.44,-1.30],[.47,-1.33]].forEach(a=>g.fillRect(rx(a[0]),ry(a[1]),9,16));
  rect(.15,.29,-1.46,-1.3,'#15191a');rect(.19,.25,-1.44,-1.32,'#e8e8e8');g.fillStyle='#b8bcb9';g.font='700 13px monospace';g.fillText('800W',rx(.58),ry(-1.54));
}
const rearTex=tex(RW,RH,g=>drawRear(g,false)),rearAlpha=tex(RW,RH,g=>drawRear(g,true));

// -- tempered-glass ceramic frit border (opaque black frame with a fading dot band) --
const GZ0=-1.62,GZ1=D/2-.22,GW=GZ1-GZ0,GH=H-.12;                      // glass spans from the rear to the front bezel
const fritAlpha=tex(Math.round(GW*100),Math.round(GH*100),(g,w,h)=>{g.fillStyle='#fff';g.fillRect(0,0,w,h);g.fillStyle='#000';g.fillRect(12,12,w-24,h-24);});

// -- motherboard: 244 x 244 mm AM4 / A520M micro-ATX, canvas px = mm * BS, I/O on the left (rear), top = up --
const BS=1024/244;
const boardTex=tex(1024,1024,(g,w,h)=>{
  const P=v=>v*BS;
  g.fillStyle='#0a1510';g.fillRect(0,0,w,h);
  const sh=g.createLinearGradient(0,0,w,h);sh.addColorStop(0,'rgba(70,150,100,.16)');sh.addColorStop(1,'rgba(0,0,0,.3)');g.fillStyle=sh;g.fillRect(0,0,w,h);
  g.lineWidth=1.6;for(let i=0;i<240;i++){g.strokeStyle='rgba(126,209,59,'+(.06+Math.random()*.12)+')';g.beginPath();let x=Math.random()*w,y=Math.random()*h;g.moveTo(x,y);g.lineTo(x+(Math.random()-.5)*240,y);g.lineTo(x+(Math.random()-.5)*240,y+(Math.random()-.5)*240);g.stroke();}
  for(let i=0;i<800;i++){const x=Math.random()*w,y=Math.random()*h,l=3+Math.random()*4;g.fillStyle=Math.random()<.55?'rgba(22,26,24,.95)':'rgba(190,170,110,.3)';if(Math.random()<.5)g.fillRect(x,y,l,l*.55);else g.fillRect(x,y,l*.55,l);}
  const blk=(x,y,bw,bh,c1,c2)=>{const gr=g.createLinearGradient(x,y,x+bw,y+bh);gr.addColorStop(0,c1);gr.addColorStop(1,c2);g.fillStyle=gr;g.fillRect(x,y,bw,bh);};
  const circ=(x,y,r,c1,c2)=>{const gr=g.createRadialGradient(x-r*.3,y-r*.3,r*.1,x,y,r);gr.addColorStop(0,c1);gr.addColorStop(1,c2);g.fillStyle=gr;g.beginPath();g.arc(x,y,r,0,PI*2);g.fill();};
  const txt=(t,x,y,sz=14,c='rgba(225,232,222,.55)')=>{g.fillStyle=c;g.font='600 '+sz+'px monospace';g.fillText(t,x,y);};
  const hdr=(x,y,cols,rows)=>{blk(P(x),P(y),P(cols*2.54+1),P(rows*2.54+1),'#1c2124','#07090a');g.fillStyle='#c7b266';for(let r=0;r<rows;r++)for(let c=0;c<cols;c++)g.fillRect(P(x+.8+c*2.54),P(y+.8+r*2.54),6,6);};
  // mounting holes
  [[237,10],[237,126],[237,236],[128,236],[60,236],[8,236],[128,126]].forEach(a=>{circ(P(a[0]),P(a[1]),P(3.4),'#d8c27a','#6e5b22');circ(P(a[0]),P(a[1]),P(1.9),'#05080a','#05080a');});
  // AM4 socket: body, retention frame, pin grid
  blk(P(87),P(55),P(58),P(58),'#2e3431','#0e1110');g.strokeStyle='#9aa49c';g.lineWidth=3;g.strokeRect(P(90),P(58),P(52),P(52));
  g.fillStyle='rgba(200,170,90,.4)';for(let r=0;r<17;r++)for(let c=0;c<17;c++)g.fillRect(P(96+c*2.4),P(64+r*2.4),3,3);
  // chokes + capacitors beside the VRM
  [[84,18],[84,32],[84,46],[84,60],[84,74],[84,88],[84,102],[84,116]].forEach(a=>circ(P(a[0]),P(a[1]),P(2.6),'#9aa49c','#1a1e1c'));
  // CPU fan header (white), CMOS battery, front-panel / USB / audio headers
  blk(P(109),P(42),P(14),P(6),'#e6e6de','#9a9c95');txt('CPU_FAN',P(106),P(40),11);
  circ(P(112),P(192),P(10),'#e3e6e3','#7e8782');circ(P(112),P(192),P(6),'#c7ccc8','#6e7772');txt('CR2032',P(101),P(210),11);
  hdr(168,224,9,2);txt('F_PANEL',P(168),P(221),11);hdr(200,224,5,2);txt('JUSB',P(202),P(221),11);hdr(14,226,5,2);txt('AUDIO',P(14),P(223),11);
  blk(P(60),P(230),P(14),P(6),'#e6e6de','#9a9c95');txt('SYS_FAN',P(58),P(228),11);
  // silkscreen
  txt('AM4',P(103),P(52),13);txt('DDR4',P(168),P(10),12);txt('PCIEX16',P(14),P(157),12);txt('M2_1',P(56),P(122),12);
  txt('A520M',P(120),P(240),30,'rgba(225,232,222,.45)');
  g.strokeStyle='rgba(225,232,222,.16)';g.lineWidth=2;g.strokeRect(P(86),P(54),P(60),P(60));g.strokeRect(P(166),P(12),P(40),P(137));});

// -- heat-sink faces / fins / shroud / GPU edge / pump cap --
const sinkTex=tex(64,128,(g,w,h)=>{const gr=g.createLinearGradient(0,0,w,0);gr.addColorStop(0,'#555d59');gr.addColorStop(1,'#1c2120');g.fillStyle=gr;g.fillRect(0,0,w,h);
  g.fillStyle='rgba(0,0,0,.7)';for(let y=3;y<h;y+=6)g.fillRect(0,y,w,2);g.fillStyle='rgba(255,255,255,.1)';for(let y=5;y<h;y+=6)g.fillRect(0,y,w,1);});
const finTex=tex(8,8,g=>{g.fillStyle='#2a302e';g.fillRect(0,0,8,8);g.fillStyle='#0b0d0d';g.fillRect(0,0,2,8);g.fillStyle='rgba(255,255,255,.07)';g.fillRect(2,0,1,8);});
finTex.wrapS=finTex.wrapT=T.RepeatWrapping;finTex.repeat.set(95,1);
const ramTex=tex(16,256,(g,w,h)=>{const gr=g.createLinearGradient(0,0,0,h);['#ff2d55','#ffe31a','#7ED13B','#27c3ff','#b44cff','#ff2d55'].forEach((c,i,a)=>gr.addColorStop(i/(a.length-1),c));g.fillStyle=gr;g.fillRect(0,0,w,h);});
ramTex.wrapT=T.RepeatWrapping;
const ramH=tex(256,8,(g,w,h)=>{const gr=g.createLinearGradient(0,0,w,0);['#ff2d55','#ffe31a','#7ED13B','#27c3ff','#b44cff','#ff2d55'].forEach((c,i,a)=>gr.addColorStop(i/(a.length-1),c));g.fillStyle=gr;g.fillRect(0,0,w,h);});
ramH.wrapS=T.RepeatWrapping;ramH.repeat.set(2,1);
const rgbH=new T.MeshBasicMaterial({map:ramH,toneMapped:false}),rgbV=new T.MeshBasicMaterial({map:ramTex,toneMapped:false});   // animated addressable-RGB strips
const psuTex=tex(1024,315,(g,w,h)=>{g.fillStyle='#090c0a';g.fillRect(0,0,w,h);
  g.strokeStyle='rgba(255,255,255,.035)';g.lineWidth=6;for(let x=-h;x<w;x+=34){g.beginPath();g.moveTo(x,h);g.lineTo(x+h,0);g.stroke();}
  g.fillStyle='rgba(255,255,255,.08)';for(let y=40;y<h-14;y+=22)for(let x=(y/22%2)*11+30;x<w-30;x+=22){g.beginPath();g.arc(x,y,5,0,PI*2);g.fill();}
  g.fillStyle='rgba(9,12,10,.9)';g.fillRect(w*.32,h*.2,w*.36,h*.6);g.strokeStyle='rgba(126,209,59,.7)';g.lineWidth=3;g.strokeRect(w*.32,h*.2,w*.36,h*.6);
  g.fillStyle='#fff';g.textBaseline='middle';g.textAlign='center';g.font='900 54px "Arial Black",Arial,sans-serif';if('letterSpacing' in g)g.letterSpacing='6px';g.fillText('CORSAIR',w/2,h*.42);
  if('letterSpacing' in g)g.letterSpacing='0px';g.fillStyle='#c9ced0';g.font='700 20px monospace';g.fillText('RM800x  ·  80 PLUS GOLD',w/2,h*.68);g.textAlign='left';
  g.fillStyle='#7ED13B';g.fillRect(0,0,w,5);});
const gpuTex=tex(1024,164,(g,w,h)=>{const gr=g.createLinearGradient(0,0,0,h);gr.addColorStop(0,'#3b4245');gr.addColorStop(1,'#0b0d0e');g.fillStyle=gr;g.fillRect(0,0,w,h);
  g.fillStyle='rgba(0,0,0,.55)';for(let x=6;x<w;x+=7)g.fillRect(x,26,2,h-46);                      // heat-sink fin ends seen through the shroud edge
  g.strokeStyle='rgba(255,255,255,.1)';g.lineWidth=3;for(let i=0;i<6;i++){g.beginPath();g.moveTo(40+i*26,h-18);g.lineTo(70+i*26,24);g.stroke();g.beginPath();g.moveTo(w-40-i*26,h-18);g.lineTo(w-70-i*26,24);g.stroke();}
  g.fillStyle='rgba(8,10,11,.95)';g.fillRect(w*.3,14,w*.4,h-28);g.strokeStyle='#e2231a';g.lineWidth=3;g.strokeRect(w*.3,14,w*.4,h-28);
  g.fillStyle='#fff';g.textBaseline='middle';g.font='italic 900 76px "Arial Black",Arial,sans-serif';g.fillText('MSI',w*.325,h*.53);
  g.fillStyle='#e2231a';g.beginPath();g.moveTo(w*.508,24);g.lineTo(w*.522,24);g.lineTo(w*.502,h-24);g.lineTo(w*.488,h-24);g.closePath();g.fill();
  g.fillStyle='#d8dcde';g.font='italic 900 30px "Arial Black",Arial,sans-serif';g.fillText('GAMING',w*.54,h*.36);g.font='700 22px monospace';g.fillText('X  TRIO',w*.54,h*.68);});
const capTex=tex(256,256,(g,w,h)=>{const r=g.createRadialGradient(w*.4,h*.35,10,w/2,h/2,w/2);r.addColorStop(0,'#2a302e');r.addColorStop(1,'#020303');g.fillStyle=r;g.fillRect(0,0,w,h);
  g.fillStyle='#fff';g.font='900 74px "Arial Black",Arial,sans-serif';g.textBaseline='middle';g.textAlign='center';g.fillText('AMD',w*.46,h*.5);g.textAlign='left';
  g.beginPath();g.moveTo(w*.76,h*.34);g.lineTo(w*.86,h*.34);g.lineTo(w*.86,h*.44);g.closePath();g.fill();       // AMD corner arrow
  g.fillStyle='#ff7a1a';g.fillRect(w*.3,h*.67,w*.4,3);});
const ioTex=tex(68,300,(g,w,h)=>{const gr=g.createLinearGradient(0,0,w,0);gr.addColorStop(0,'#3a4244');gr.addColorStop(1,'#12171a');g.fillStyle=gr;g.fillRect(0,0,w,h);
  g.save();g.translate(w/2,h/2);g.rotate(-PI/2);g.fillStyle='rgba(225,232,222,.8)';g.font='800 24px sans-serif';g.textAlign='center';g.textBaseline='middle';g.fillText('RYZEN  ·  AM4',0,0);g.restore();
  g.fillStyle='rgba(0,0,0,.5)';for(let y=10;y<h-10;y+=9)if(y<h*.3||y>h*.7)g.fillRect(6,y,w-12,3);});
const chipTex=tex(64,64,(g,w,h)=>{const gr=g.createLinearGradient(0,0,w,h);gr.addColorStop(0,'#4a524e');gr.addColorStop(1,'#151a18');g.fillStyle=gr;g.fillRect(0,0,w,h);g.fillStyle='rgba(0,0,0,.55)';for(let y=4;y<h;y+=8)g.fillRect(0,y,w,2);
  g.fillStyle='rgba(15,18,17,.9)';g.fillRect(8,22,48,20);g.fillStyle='#e8ece9';g.font='700 15px sans-serif';g.textAlign='center';g.textBaseline='middle';g.fillText('A520',w/2,32);});
const badgeTex=tex(560,95,(g,w,h)=>{g.fillStyle='#0a0c0d';g.fillRect(0,0,w,h);g.textBaseline='middle';g.fillStyle='#ff7a1a';g.font='900 44px "Arial Black",Arial,sans-serif';g.fillText('RYZEN',24,h/2+2);g.fillStyle='#e8ece9';g.fillText('7',w*.54,h/2+2);g.font='900 30px "Arial Black",Arial,sans-serif';g.fillText('AMD',w-130,h/2+2);});

await tick();
/* ======================= CHASSIS ======================= */
const sd=D-.22,sz=-.11;                                                      // shell depth: everything behind the front bezel
box(W,.06,sd,steel,0,H/2-.03,sz).name='roof';
box(W,.06,sd,steel,0,-H/2+.03,sz).name='floor';
box(.04,H-.12,sd,std({color:0x07090a,metalness:.2,roughness:.85}),W/2-.02,0,sz).name='tray';                            // solid steel side panel (board tray)
const trayTex=tex(308,328,(g,w,h)=>{const zx=z=>(z+1.65)*100,yy=y=>(1.64-y)*100;
  g.fillStyle='#0b0e0f';g.fillRect(0,0,w,h);g.fillStyle='rgba(255,255,255,.035)';for(let y=10;y<h;y+=24)g.fillRect(0,y,w,2);g.fillStyle='rgba(0,0,0,.4)';for(let y=12;y<h;y+=24)g.fillRect(0,y,w,2);
  g.fillStyle='rgba(0,0,0,.75)';for(let y=yy(1.35);y<yy(.65);y+=10)for(let x=zx(.62);x<zx(1.32);x+=10){g.beginPath();g.arc(x+((y/10|0)%2)*5,y,2.6,0,PI*2);g.fill();}
  const cut=(z0,z1,y0,y1)=>{g.fillStyle='#020303';g.fillRect(zx(z0),yy(y1),(z1-z0)*100,(y1-y0)*100);g.strokeStyle='#1d2325';g.lineWidth=5;g.strokeRect(zx(z0),yy(y1),(z1-z0)*100,(y1-y0)*100);};
  cut(-1.42,-1.14,1.14,1.40);cut(.7,1.02,.15,.6);cut(.28,.64,-.95,-.82);});
const trayDecal=new T.Mesh(new T.PlaneGeometry(sd,H-.12),std({map:trayTex,roughness:.8,metalness:.2}));trayDecal.rotation.y=-PI/2;trayDecal.position.set(W/2-.042,0,sz);rig.add(trayDecal);
const rear=new T.Mesh(new T.PlaneGeometry(W,H),new T.MeshStandardMaterial({map:rearTex,alphaMap:rearAlpha,alphaTest:.5,side:T.DoubleSide,metalness:.3,roughness:.6,envMapIntensity:.35}));
rear.rotation.y=PI;rear.position.z=-D/2+.006;rig.add(rear);
// front bezel + perforated mesh panel set back inside it
box(W,.14,.22,trim,0,H/2-.07,D/2-.11);box(W,.14,.22,trim,0,-H/2+.07,D/2-.11);
[-1,1].forEach(s=>box(.14,H-.28,.22,trim,s*(W/2-.07),0,D/2-.11));
const front=new T.Mesh(new T.PlaneGeometry(W-.24,H-.24),new T.MeshStandardMaterial({color:0x14181a,metalness:.25,roughness:.65,envMapIntensity:.35,alphaMap:holes,alphaTest:.5,side:T.DoubleSide}));
front.position.z=D/2-.03;rig.add(front);
const frontFans=new T.Group();rig.add(frontFans);
[-1.05,0,1.05].forEach(y=>{const f=makeFan(1.0);f.position.set(0,y,D/2-.17);frontFans.add(f);});
// accents: inset strip on the glass-side bezel + diagonal slash across the mesh
box(.03,H-.5,.02,neon,-W/2+.07,0,D/2+.005);
const slash=box(.035,1.0,.03,neon,.25,-1.0,D/2+.012);slash.rotation.z=.75;
// front I/O on the top bezel: power button with glow ring, two USB 3 ports, audio jack
const io=new T.Group();io.position.set(0,H/2-.07,D/2+.012);rig.add(io);
const pb=new T.Mesh(new T.CylinderGeometry(.045,.045,.03,28),metal);pb.rotation.x=PI/2;pb.position.set(.46,0,.012);io.add(pb);
const pr=new T.Mesh(new T.TorusGeometry(.058,.007,8,32),neon);pr.position.set(.46,0,.014);io.add(pr);
[-.38,-.2].forEach(x=>{box(.12,.04,.03,std({color:0x050606,roughness:.6}),x,0,.01,io);box(.095,.012,.032,std({color:0x1b5cff,roughness:.5}),x,0,.014,io);});
const jack=new T.Mesh(new T.CylinderGeometry(.016,.016,.03,16),std({color:0x050606,roughness:.5}));jack.rotation.x=PI/2;jack.position.set(-.02,0,.012);io.add(jack);
const badge=new T.Mesh(new T.PlaneGeometry(.56,.095),std({map:badgeTex,roughness:.5,metalness:.3}));badge.position.set(0,-H/2+.07,D/2+.002);rig.add(badge);   // AMD Ryzen case badge
box(.025,3.0,.025,rgbV,-.72,0,D/2-.275);                                       // vertical RGB strip behind the glass
// feet
[[-.62,-1.15],[.62,-1.15],[-.62,1.15],[.62,1.15]].forEach(a=>box(.2,.1,.34,trim,a[0],-H/2-.05,a[1]));

await tick();
/* ======================= MOTHERBOARD (micro-ATX) ======================= */
const XB=.69,YT=1.07,ZR=-1.55;                                              // face of the board, top edge, rear edge
const BZ=v=>ZR+v/U,BY=v=>YT-v/U;                                            // board mm -> rig units (v from the rear / from the top)
const sinkFace=std({map:sinkTex,metalness:.6,roughness:.45}),sinkBody=std({color:0x23292a,metalness:.7,roughness:.45});
const sinkMats=[sinkBody,sinkFace,sinkBody,sinkBody,sinkBody,sinkBody];
const slotMat=std({color:0x0b0e0f,roughness:.5,metalness:.2}),hdrMat=std({color:0xd9d9d1,roughness:.6}),ioBody=std({color:0x30373a,metalness:.8,roughness:.4}),sataMat=std({color:0x0c0f10,roughness:.5});
// part(lengthZ mm, lengthY mm, height mm, bx, by, material): a component standing on the board
const part=(lz,ly,hh,bx,by,m)=>box(hh/U,ly/U,lz/U,m,XB-hh/2/U,BY(by+ly/2),BZ(bx+lz/2));
const mobo=box(.02,2.03,2.03,plastic,.70,YT-1.015,ZR+1.015);
mobo.material=[plastic,std({map:boardTex,roughness:.78,metalness:.1}),plastic,plastic,plastic,plastic];
part(36,102,26,42,16,sinkMats);                                             // VRM heat-sink (rear side)
part(88,34,22,78,4,sinkMats);                                               // VRM heat-sink (top)
part(34,150,40,0,4,[ioBody,std({map:ioTex,metalness:.6,roughness:.45}),ioBody,ioBody,ioBody,ioBody]);                                                 // rear I/O housing
part(32,32,16,182,166,[sinkBody,std({map:chipTex,metalness:.6,roughness:.45}),sinkBody,sinkBody,sinkBody,sinkBody]);                                            // chipset heat-sink
const ssdPart=part(86,20,10,56,124,sinkMats);                                             // M.2 SSD heat-sink
part(90,14,11,12,160,slotMat);part(26,12,11,12,181,slotMat);part(26,12,11,12,201,slotMat);   // PCIe x16 + two x1
[172,182,192,202].forEach(c=>part(7,133,10,c-3.5,14,slotMat));              // DIMM slots
part(12,52,17,226,78,hdrMat);                                               // 24-pin ATX
part(26,11,14,44,1,hdrMat);                                                 // 8-pin CPU power
part(14,6,6,109,42,hdrMat);                                                 // CPU fan header
[0,1,2,3].forEach(i=>part(14,8,8,222,150+i*11,sataMat));                    // SATA ports

// RAM: two DDR4 sticks in slots A2/B2 with flowing RGB light-bar on the edge facing the glass
const ram=new T.Group();rig.add(ram);
const ramBody=std({color:0x1a1f21,metalness:.7,roughness:.35});
const ramLight=std({map:ramTex,emissiveMap:ramTex,emissive:0xffffff,emissiveIntensity:1.0});
[182,202].forEach(c=>{const z=BZ(c),y=BY(14+66.5);box(.29,1.108,.068,ramBody,.65-.145,y,z,ram);box(.07,1.02,.07,ramLight,.65-.29-.035,y,z,ram);});

await tick();
/* ======================= CPU COOLER: 240 mm AIO ======================= */
// pump block sits on the AM4 socket
const aio=new T.Group();aio.position.set(.41,BY(84),BZ(116));rig.add(aio);
const pump=new T.Mesh(new T.CylinderGeometry(.28,.28,.42,48),metal);pump.rotation.z=PI/2;pump.name='pump';aio.add(pump);
const cap=new T.Mesh(new T.CircleGeometry(.25,48),std({map:capTex,metalness:.6,roughness:.25}));cap.rotation.y=-PI/2;cap.position.x=-.212;aio.add(cap);
const capRing=makeFan(.5,3,{frame:false,blades:false});capRing.rotation.y=-PI/2;capRing.position.x=-.214;aio.add(capRing);
// radiator under the roof, fans pulling through it
const RAD_X=.05,RAD_Y=H/2-.06-.11,RAD_Z=.15;
const radBody=std({color:0x1d2221,metalness:.7,roughness:.45}),radSide=std({map:finTex,roughness:.5,metalness:.6});
box(1.0,.22,2.31,[radBody,radSide,radBody,radBody,radBody,radBody],RAD_X,RAD_Y,RAD_Z).name='rad';
[-.5,.5].forEach(o=>{const f=makeFan(1.0,4);f.rotation.x=PI/2;f.position.set(RAD_X,RAD_Y-.21,RAD_Z+o);rig.add(f);});
// rear exhaust fan (sits behind the grille opening in the rear panel)
const rf=makeFan(1.0,3);rf.position.set(FAN_X,FAN_Y,-D/2+.14);rig.add(rf);
// tubes: pump -> rear end of the radiator
sleeve([[.33,.66,-.68],[.33,.88,-.74],[.28,1.18,-1.02],[.2,1.4,-1.12],[.2,1.5,-1.04]],1,[0,0,0],.048);
sleeve([[.33,.66,-.49],[.33,.9,-.58],[.1,1.2,-1.1],[.08,1.4,-1.14],[.08,1.5,-1.04]],1,[0,0,0],.048);

await tick();
/* ======================= GRAPHICS CARD (horizontal, seated in the top PCIe x16 slot) ======================= */
if(SHOW_GPU){
  const gy=SLOT_Y(0),zc=-.45;                                               // PCB plane = slot centre, card spans z -1.56 .. +0.66
  const gshroud=rbox(.98,.365,2.22,.05,std({color:0x1b2120,metalness:.55,roughness:.4}),.06,gy-.195,zc);gshroud.name='gpu';
  const pcbM=std({color:0x0e1a14,roughness:.55});
  box(.98,.02,2.1,pcbM,.06,gy,zc-.05).name='gpu-pcb';                                                   // PCB (kept clear of the chipset heat-sink)
  box(.11,.02,.75,pcbM,.605,gy,-1.075).name='gpu-fingers';                                              // gold-finger edge seated in the x16 slot
  box(1.0,.015,2.2,std({color:0x2c3330,metalness:.85,roughness:.35}),.06,gy+.0175,zc);                   // backplate
  const edge=new T.Mesh(new T.PlaneGeometry(2.12,.34),std({map:gpuTex,emissiveMap:gpuTex,emissive:0xffffff,emissiveIntensity:.55,roughness:.5,metalness:.4}));
  edge.rotation.y=-PI/2;edge.position.set(.06-.49-.002,gy-.195,zc);rig.add(edge);                          // glass-facing edge: logo + light strip
  box(.015,.02,2.06,rgbH,-.437,gy-.04,zc);                                                              // RGB light strip on the card edge
  box(.92,.34,.025,metal,.09,(SLOT_Y(0)+SLOT_Y(1))/2,-D/2+.045).name='gpu-bracket';                       // 2-slot I/O bracket
  // 8-pin PCIe power plug on the glass-side edge near the front, cable dives into the PSU shroud
  box(.22,.11,.31,plastic,-.43-.11,gy-.05,.38).name='gpu-plug';
  sleeve([[-.65,gy-.05,.38],[-.70,gy-.09,.36],[-.69,-.75,.30],[-.55,-.98,.22],[-.47,-1.02,.18]],4,[0,0,.03],.014,sleeveW);
}

await tick();
/* ======================= POWER ======================= */
// PSU shroud (basement) carrying the DOi PC badge
const shroud=box(1.5,.63,2.11,[plastic,std({map:psuTex,roughness:.5,metalness:.3}),std({map:tex(256,360,(g,w,h)=>{g.fillStyle='#0b0e0d';g.fillRect(0,0,w,h);g.fillStyle='rgba(0,0,0,.85)';for(let y=14;y<h*.55;y+=12)for(let x=20;x<w-20;x+=16){g.beginPath();g.ellipse(x+((y/12|0)%2)*8,y,5,2.6,0,0,PI*2);g.fill();}g.fillStyle='rgba(255,255,255,.05)';g.fillRect(0,h*.58,w,2);}),metalness:.4,roughness:.5}),plastic,plastic,plastic],0,-H/2+.06+.315,-.555);shroud.name='psu';
const grom=new T.Mesh(new T.PlaneGeometry(.32,.3),std({color:0x020303,roughness:.9}));grom.rotation.x=-PI/2;grom.position.set(-.47,-1.0095,.15);rig.add(grom);   // cable pass-through
box(.02,.025,2.07,rgbH,-.752,-1.035,-.555);box(.02,.025,2.07,rgbH,-.752,-1.60,-.555);                // glowing top + bottom edge of the shroud
const grom2=new T.Mesh(new T.PlaneGeometry(.2,.2),std({color:0x020303,roughness:.9}));grom2.rotation.x=-PI/2;grom2.position.set(.42,-1.0095,.38);rig.add(grom2);
// 24-pin: white braided ribbon swoops down in front of the card into the shroud
sleeve([[.54,.0,.39],[.52,-.15,.62],[.48,-.4,.78],[.46,-.8,.78],[.44,-.99,.5],[.42,-1.02,.4]],6,[.022,0,0],.015,sleeveW);
// 8-pin CPU cable runs into the tray cut-out
sleeve([[.62,1.0,-1.08],[.56,1.04,-1.12],[.66,1.2,-1.22],[.75,1.26,-1.28]],4,[0,0,.02],.014);

await tick();
/* ---- podium, light pool, focus spotlight ---- */
const pod=new T.Mesh(new T.CylinderGeometry(2.3,2.4,.2,64),std({color:0x0a0e0b,metalness:.9,roughness:.2}));pod.position.y=.1;scene.add(pod);
const blob=new T.Mesh(new T.PlaneGeometry(W+1.0,D+1.0),new T.MeshBasicMaterial({map:tex(256,256,(g,w,h)=>{const r=g.createRadialGradient(w/2,h/2,10,w/2,h/2,w/2);r.addColorStop(0,'rgba(0,0,0,.9)');r.addColorStop(.55,'rgba(0,0,0,.55)');r.addColorStop(1,'rgba(0,0,0,0)');g.fillStyle=r;g.fillRect(0,0,w,h);}),transparent:true,depthWrite:false}));
blob.rotation.x=-PI/2;blob.position.y=.203;spinner.add(blob);   // soft contact shadow under the case
const ring=new T.Mesh(new T.TorusGeometry(2.33,.025,10,96),neon);ring.rotation.x=PI/2;ring.position.y=.2;scene.add(ring);
const ring2=new T.Mesh(new T.TorusGeometry(1.8,.012,8,96),new T.MeshBasicMaterial({color:0x7ED13B,transparent:true,opacity:.35}));ring2.rotation.x=PI/2;ring2.position.y=.205;scene.add(ring2);
const pool=new T.Mesh(new T.CircleGeometry(2.2,48),new T.MeshBasicMaterial({map:tex(256,256,(g,w,h)=>{const r=g.createRadialGradient(w/2,h/2,0,w/2,h/2,w/2);r.addColorStop(0,'rgba(210,255,180,.3)');r.addColorStop(.6,'rgba(126,209,59,.14)');r.addColorStop(1,'rgba(0,0,0,0)');g.fillStyle=r;g.fillRect(0,0,w,h);}),transparent:true,blending:T.AdditiveBlending,depthWrite:false}));
pool.rotation.x=-PI/2;pool.position.y=.205;scene.add(pool);
[[2.9,.2],[1.7,.16]].forEach(([r,o])=>{const c=new T.ConeGeometry(r,12,32,1,true);c.translate(0,-6,0);
  const m=new T.Mesh(c,new T.ShaderMaterial({transparent:true,depthWrite:false,blending:T.AdditiveBlending,side:T.DoubleSide,uniforms:{c:{value:new T.Color(0xd8ffc0)},op:{value:o}},
   vertexShader:'varying vec3 vN;varying vec3 vV;varying float vY;void main(){vN=normalize(normalMatrix*normal);vec4 mv=modelViewMatrix*vec4(position,1.);vV=normalize(-mv.xyz);vY=position.y;gl_Position=projectionMatrix*mv;}',
   fragmentShader:'uniform vec3 c;uniform float op;varying vec3 vN;varying vec3 vV;varying float vY;void main(){float t=clamp(-vY/12.,0.,1.);float f=pow(1.-abs(dot(normalize(vN),normalize(vV))),1.5);float a=(f*.9+.1)*smoothstep(.6,.82,t)*(1.-smoothstep(.93,1.,t))*op;gl_FragColor=vec4(c*a,a);}'}));
  m.position.set(0,12.2,0);scene.add(m);});
const spot=new T.SpotLight(0xfff4e6,3,0,.32,.7,0);spot.position.set(.8,8.6,1.4);spot.target.position.set(0,2,0);
scene.add(spot,spot.target);
const rimG=new T.DirectionalLight(0x7ED13B,1.0);rimG.position.set(-5,3,-5);
scene.add(rimG,new T.HemisphereLight(0x9fb8a0,0x050806,.18));
// interior RGB glow: short range so it lights the board and hardware, not the outside of the case
const inA=new T.PointLight(0xff2d55,2.2,3.4),inB=new T.PointLight(0x7ED13B,1.6,3),inC=new T.PointLight(0x27c3ff,1.7,2.6);
inA.position.set(.15,.75,-.4);inB.position.set(.1,-.5,.35);inC.position.set(0,-1.45,.1);rig.add(inA,inB,inC);   // inC = underglow from the PSU basement
const hl=new T.PointLight(0x9bff4a,0,3.2);scene.add(hl);

/* ---- tempered glass (last, so it composites over the interior) ---- */
const gcz=(GZ0+GZ1)/2;
const frit=new T.Mesh(new T.PlaneGeometry(GW,GH),new T.MeshStandardMaterial({color:0x050606,alphaMap:fritAlpha,alphaTest:.5,roughness:.6,metalness:.3}));
frit.rotation.y=-PI/2;frit.position.set(-W/2+.02,0,gcz);rig.add(frit);
const glass=new T.Mesh(new T.BoxGeometry(.03,GH,GW),new T.MeshStandardMaterial({color:0x0b1510,metalness:0,roughness:.06,transparent:true,opacity:.24,envMapIntensity:1.4,depthWrite:false}));
glass.position.set(-W/2,0,gcz);glass.renderOrder=5;rig.add(glass);
// four thumb-screws holding the glass
const screwM=std({color:0x2a2f2d,metalness:.85,roughness:.35});
[[-1.57,1.59],[-1.57,-1.59],[1.39,1.59],[1.39,-1.59]].forEach(a=>{const s=new T.Mesh(new T.CylinderGeometry(.035,.035,.045,16),screwM);s.rotation.z=PI/2;s.position.set(-W/2-.02,a[1],a[0]);rig.add(s);});
const haloTex=tex(128,128,(g,w,h)=>{const r=g.createRadialGradient(w/2,h/2,0,w/2,h/2,w/2);r.addColorStop(0,'rgba(255,255,255,.9)');r.addColorStop(.4,'rgba(255,255,255,.3)');r.addColorStop(1,'rgba(255,255,255,0)');g.fillStyle=r;g.fillRect(0,0,w,h);});
const halos=[];
const halo=(w,h,x,y,z,light,k)=>{const m=new T.Mesh(new T.PlaneGeometry(w,h),new T.MeshBasicMaterial({map:haloTex,transparent:true,opacity:k,blending:T.AdditiveBlending,depthWrite:false,toneMapped:false}));m.rotation.y=-PI/2;m.position.set(x,y,z);m.renderOrder=4;rig.add(m);halos.push({m,light});};
halo(1.0,1.0,.17,BY(84),BZ(116),inB,.6);                          // pump ring bloom
halo(.7,1.6,.25,BY(14+66.5),(BZ(182)+BZ(202))/2,inA,.5);          // RAM bloom
if(SHOW_GPU)halo(2.5,.5,-.46,SLOT_Y(0)-.2,-.45,inC,.45);           // GPU light-strip bloom
halo(2.1,.4,-.77,-1.035,-.555,inC,.4);halo(2.1,.4,-.77,-1.60,-.555,inC,.35);   // shroud strip bloom
const edgeM=new T.MeshBasicMaterial({color:0xbfe8cf,transparent:true,opacity:.3,depthWrite:false});   // polished glass edges
[[.034,.012,GW,0,GH/2,gcz],[.034,.012,GW,0,-GH/2,gcz],[.034,GH,.012,0,0,GZ1],[.034,GH,.012,0,0,GZ0]].forEach(a=>{const e=box(a[0],a[1],a[2],edgeM,-W/2+a[3],a[4],a[5]);e.renderOrder=5;});
const streak=new T.Mesh(new T.PlaneGeometry(GW*.96,GH*.96),new T.MeshBasicMaterial({map:tex(256,256,(g,w,h)=>{g.clearRect(0,0,w,h);const gr=g.createLinearGradient(0,0,w,h);gr.addColorStop(0,'rgba(255,255,255,0)');gr.addColorStop(.28,'rgba(255,255,255,0)');gr.addColorStop(.36,'rgba(255,255,255,.55)');gr.addColorStop(.42,'rgba(255,255,255,0)');gr.addColorStop(.52,'rgba(255,255,255,.28)');gr.addColorStop(.55,'rgba(255,255,255,0)');gr.addColorStop(1,'rgba(255,255,255,0)');g.fillStyle=gr;g.fillRect(0,0,w,h);}),transparent:true,opacity:.16,blending:T.AdditiveBlending,depthWrite:false}));
streak.rotation.y=-PI/2;streak.position.set(-W/2-.02,0,gcz);streak.renderOrder=6;rig.add(streak);   // soft reflection across the glass
// the environment map is only meant for the glass and bare metal; keep it from washing out the dark interior
spinner.traverse(o=>{const m=o.material;(Array.isArray(m)?m:[m]).forEach(x=>{if(x&&x.isMeshStandardMaterial&&x!==glass.material&&!x._envScaled){x._envScaled=1;x.envMapIntensity=(x.envMapIntensity===undefined?1:x.envMapIntensity)*.45;}});});

/* ---- interaction ---- */
let ang=.7,vel=0,drag=false,lastX=0,target=null,hlRef=null,visible=true;
const AUTO=reduce?0:.003,wrap=(a,t)=>a+((t-a+PI)%(2*PI)+2*PI)%(2*PI)-PI;
stage.addEventListener('pointerdown',e=>{drag=true;target=null;lastX=e.clientX;vel=0;if(focused)clear();});
addEventListener('pointermove',e=>{if(!drag)return;const d=e.clientX-lastX;lastX=e.clientX;ang+=d*.009;vel=d*.009;});
addEventListener('pointerup',()=>{drag=false;});
// ---- spec hover/tap: turn to the part, zoom in and centre it, dim the rest of the rig, draw a glowing frame + label ----
scene.updateMatrixWorld(true);
const boxOf=o=>{const b=new T.Box3().setFromObject(o),c=new T.Vector3(),sz=new T.Vector3();b.getCenter(c);b.getSize(sz);c.y-=rig.position.y;sz.x+=.07;sz.y+=.07;sz.z+=.07;return{c,s:sz};};   // rig-local (rig is un-rotated at build time)
// a = spin angle that shows the part, z = how far the camera moves in
const FOCUS={cpu:{o:aio,a:1.1,z:1.7,tag:'CPU'},board:{o:mobo,a:1.1,z:.9,tag:'MOTHERBOARD'},ram:{o:ram,a:1.1,z:1.8,tag:'MEMORY'},ssd:{o:ssdPart,a:1.1,z:2.2,tag:'STORAGE'},fans:{o:frontFans,a:.45,z:.6,tag:'CASE FANS'},psu:{o:shroud,a:1.1,z:1.0,tag:'POWER'}};
Object.keys(FOCUS).forEach(k=>{FOCUS[k].b=boxOf(FOCUS[k].o);});
FOCUS.board.b.s.x=.3;FOCUS.board.b.c.x=XB-.15;                                // the board is a thin slab: give its frame some depth
const hudMat=new T.MeshBasicMaterial({color:0x9bff4a,transparent:true,opacity:.9,depthTest:false,toneMapped:false});
const hud=new T.Group();hud.visible=false;rig.add(hud);
const bars=[];for(let i=0;i<12;i++){const m=new T.Mesh(new T.BoxGeometry(1,1,1),hudMat);m.renderOrder=20;hud.add(m);bars.push(m);}
function setHud(b){const th=.014,AX=['x','y','z'];let k=0;
  for(let a=0;a<3;a++){const p=(a+1)%3,q=(a+2)%3;[-1,1].forEach(sp=>[-1,1].forEach(sq=>{const m=bars[k++];m.position.set(0,0,0);m.scale.set(th,th,th);m.position[AX[p]]=sp*b.s[AX[p]]/2;m.position[AX[q]]=sq*b.s[AX[q]]/2;m.scale[AX[a]]=b.s[AX[a]]+th;}));}
  hud.position.copy(b.c);}
const lblC=document.createElement('canvas');lblC.width=512;lblC.height=112;
const lblT=new T.CanvasTexture(lblC);lblT.encoding=T.sRGBEncoding;
const lbl=new T.Sprite(new T.SpriteMaterial({map:lblT,transparent:true,depthTest:false,toneMapped:false}));lbl.scale.set(1.9,.416,1);lbl.renderOrder=21;lbl.visible=false;rig.add(lbl);
function setLabel(tag,text){const g=lblC.getContext('2d');g.clearRect(0,0,512,112);g.fillStyle='rgba(8,12,9,.9)';g.fillRect(0,0,512,112);g.strokeStyle='#7ED13B';g.lineWidth=4;g.strokeRect(2,2,508,108);
  g.fillStyle='#7ED13B';g.font='600 22px monospace';g.textBaseline='alphabetic';g.fillText(String(tag).toUpperCase(),22,38);
  let fs=36;g.font='700 '+fs+'px "Bricolage Grotesque",Arial,sans-serif';while(g.measureText(text).width>468&&fs>16){fs-=2;g.font='700 '+fs+'px "Bricolage Grotesque",Arial,sans-serif';}
  g.fillStyle='#fff';g.fillText(text,22,86);lblT.needsUpdate=true;}
const LOOKt=new T.Vector3(0,2,0);let focused=null,expo=.88,expoT=.88,ft=0;
const touchy=matchMedia('(hover: none)').matches;
const mark=btn=>{if(specs)specs.querySelectorAll('button').forEach(x=>x.classList.toggle('is-on',x===btn));};
const focus=(n,btn)=>{const f=FOCUS[n];if(!f)return;clearTimeout(ft);focused=f;hlRef=f.o;target=wrap(ang,f.a);camZt=BASE-f.z;expoT=.62;
  setHud(f.b);setLabel(btn?btn.querySelector('span').textContent:f.tag,btn?btn.querySelector('b').textContent:'');
  lbl.position.set(-1.05,Math.min(f.b.c.y+f.b.s.y/2+.3,1.95),f.b.c.z);hud.visible=lbl.visible=true;mark(btn);};
const clear=()=>{clearTimeout(ft);focused=null;hlRef=null;target=null;camZt=BASE;expoT=.88;hud.visible=lbl.visible=false;mark(null);};
if(specs){specs.querySelectorAll('button').forEach(b=>{
  ['mouseenter','focus'].forEach(ev=>b.addEventListener(ev,()=>focus(b.dataset.part,b)));
  b.addEventListener('click',()=>{focus(b.dataset.part,b);if(touchy)ft=setTimeout(clear,6000);});   // on touch screens there is no mouse-leave, so release after 6 s
});specs.addEventListener('mouseleave',clear);specs.addEventListener('focusout',clear);}

let BASE_FIT=1;
function size(){const w=stage.clientWidth,h=stage.clientHeight;if(!w||!h)return;renderer.setSize(w,h,false);camera.aspect=w/h;camera.updateProjectionMatrix();BASE_FIT=Math.max(1,.98/camera.aspect);}
new ResizeObserver(size).observe(stage);size();
new IntersectionObserver(e=>visible=e[0].isIntersecting).observe(stage);
const clock=new T.Clock(),v3=new T.Vector3();let fAcc=0,fN=0,fSkip=40,qChk=0;
function frame(){requestAnimationFrame(frame);if(!visible||document.hidden)return;
  const dt=Math.min(clock.getDelta(),.05),t=clock.elapsedTime;
  if(qChk<6){if(fSkip>0)fSkip--;else{fAcc+=dt;if(++fN===90){if(fAcc/fN>.026&&PR>1){PR=Math.max(1,PR-.25);renderer.setPixelRatio(PR);size();}fAcc=0;fN=0;qChk++;}}}
  if(!drag){if(target!==null){ang+=(target-ang)*.08;}else{vel*=.94;ang+=vel+AUTO;}}
  spinner.rotation.y=ang;
  fans.forEach((f,i)=>{if(f.spin)f.spin.rotation.z-=dt*f.speed;f.ringG.rotation.z+=dt*(.9+(i%3)*.15);});
  ramTex.offset.y=-t*.35;
  inA.color.setHSL((t*.05+.33)%1,1,.55);inB.color.setHSL((t*.05+.7)%1,1,.5);inC.color.setHSL((t*.05+.15)%1,1,.5);ramH.offset.x=-t*.12;halos.forEach(h=>h.m.material.color.copy(h.light.color));
  if(hlRef){hlRef.getWorldPosition(v3);v3.y+=.2;v3.z+=1.2;hl.position.lerp(v3,.15);hl.intensity+=(6-hl.intensity)*.12;}else hl.intensity*=.9;
  if(focused){hud.getWorldPosition(v3);LOOKt.copy(v3);hudMat.opacity=.55+.4*Math.sin(t*5);}else LOOKt.set(0,2,0);
  LOOK.lerp(LOOKt,.08);expo+=(expoT-expo)*.08;renderer.toneMappingExposure=expo;
  camZ+=(camZt*BASE_FIT-camZ)*.06;camera.position.set(Math.sin(t*.35)*.15,2.5+Math.sin(t*.5)*.12,camZ);camera.lookAt(LOOK);
  renderer.render(scene,camera);}
requestAnimationFrame(frame);
stage.classList.add('gl');stage.classList.remove('is-loading');
}catch(err){console.warn('3D rig unavailable, using CSS fallback',err);renderer.domElement.remove();showFallback();}
}
const nv=navigator,cn=nv.connection||{};
const lite=cn.saveData||(innerWidth<768&&((nv.deviceMemory&&nv.deviceMemory<=4)||(nv.hardwareConcurrency&&nv.hardwareConcurrency<=4)));
if(lite||!stageEl){if(lite)console.info('3D rig skipped (data saver / low-end phone)');showFallback();return;} // slow phones keep the light CSS rig and never download Three.js
const sc=document.createElement('script');sc.src='https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js';sc.onload=init;sc.onerror=()=>{console.warn('3D rig: could not load Three.js from cdnjs');showFallback();};const loadThree=()=>document.head.appendChild(sc);const idle=()=>('requestIdleCallback' in window)?requestIdleCallback(loadThree,{timeout:1200}):setTimeout(loadThree,300);
if(document.readyState!=='loading')idle();else addEventListener('DOMContentLoaded',idle);   // start at DOM-ready, not after every image has loaded
setTimeout(()=>{if(!stageEl.classList.contains('gl'))showFallback();},15000);               // watchdog: never leave the stage empty
})();
