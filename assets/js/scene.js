/* three.js staircase for every .ms-3d widget: scroll-driven camera ride, weld sparks, bloom. */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';

const MS = window.MS || (window.MS = { mx: 0, my: 0 });
const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
const small = innerWidth < 800;
const sm = (x) => x * x * (3 - 2 * x), clamp01 = (x) => Math.min(1, Math.max(0, x));

function build(root) {
  const canvas = root.querySelector('.ms-gl');
  if (!canvas || root.dataset.glInit) return;
  root.dataset.glInit = '1';
  try {
    const renderer = new THREE.WebGLRenderer({ canvas, antialias: !small, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(devicePixelRatio, small ? 1.5 : 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.05;
    const BG = 0x07080A;
    const scene = new THREE.Scene(); scene.background = new THREE.Color(BG); scene.fog = new THREE.FogExp2(BG, 0.032);
    scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture; scene.environmentIntensity = 0.55;
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 80);
    const key = new THREE.DirectionalLight(0xffffff, 1.8); key.position.set(4, 8, 5); scene.add(key);
    const rim = new THREE.PointLight(0xff6a1f, 120, 40); rim.position.set(-5, 1, -3); scene.add(rim);
    const warm = new THREE.PointLight(0xff8a3d, 40, 14); scene.add(warm);

    const steel = new THREE.MeshStandardMaterial({ color: 0xa4abb3, metalness: 1, roughness: 0.24 });
    const dark = new THREE.MeshStandardMaterial({ color: 0x1b1f24, metalness: .92, roughness: .34 });
    const copper = new THREE.MeshStandardMaterial({ color: 0xff7a35, metalness: 1, roughness: .22 });
    [steel, dark, copper].forEach(m => m.envMapIntensity = .6);
    const glow = new THREE.MeshBasicMaterial({ color: new THREE.Color(3.2, 1.05, .3), toneMapped: false });

    const stair = new THREE.Group();
    const N = 18, R = 1.1, r0 = .17, rise = .27, ang = .47, T = .07, H = N * rise, colH = H + 1.6;
    const col = new THREE.Mesh(new THREE.CylinderGeometry(r0, r0, colH, 48), steel); col.position.y = colH / 2 - .5; stair.add(col);
    const sh = new THREE.Shape(); sh.absarc(0, 0, R, 0, ang * .985, false); sh.absarc(0, 0, r0, ang * .985, 0, true); sh.closePath();
    const treadGeo = new THREE.ExtrudeGeometry(sh, { depth: T, bevelEnabled: true, bevelSize: .012, bevelThickness: .012, bevelSegments: 2, curveSegments: 14 }); treadGeo.rotateX(-Math.PI / 2);
    const balGeo = new THREE.CylinderGeometry(.013, .013, .95, 8), chord = 2 * R * Math.sin(ang * .49), edgeGeo = new THREE.BoxGeometry(.022, .016, chord);
    for (let i = 0; i < N; i++) {
      const t = new THREE.Mesh(treadGeo, dark); t.rotation.y = i * ang; t.position.y = i * rise; stair.add(t);
      const a = i * ang + ang / 2;
      const e = new THREE.Mesh(edgeGeo, glow); e.position.set((R - .01) * Math.cos(a), i * rise + T * .5 + .01, -(R - .01) * Math.sin(a)); e.rotation.y = a; stair.add(e);
      const b = new THREE.Mesh(balGeo, steel), rb = R - .045; b.position.set(rb * Math.cos(a), i * rise + T + .475, -rb * Math.sin(a)); stair.add(b);
    }
    const pts = [];
    for (let k = 0; k <= N * 4; k++) { const tt = k / 4, a = tt * ang + ang / 2, rb = R - .045; pts.push(new THREE.Vector3(rb * Math.cos(a), tt * rise + T + .95, -rb * Math.sin(a))); }
    stair.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts), 360, .03, 12), copper));
    const baseY = -H / 2 - .4;
    for (const [r, w] of [[1.7, .008], [2.5, .006], [3.5, .005]]) {
      const ring = new THREE.Mesh(new THREE.RingGeometry(r, r + w, 128), new THREE.MeshBasicMaterial({ color: new THREE.Color(2.2, .8, .25), side: THREE.DoubleSide, transparent: true, opacity: .55, toneMapped: false }));
      ring.rotation.x = -Math.PI / 2; ring.position.y = -.38; stair.add(ring);
    }
    const plate = new THREE.Mesh(new THREE.CylinderGeometry(1.5, 1.5, .06, 64), dark); plate.position.y = -.4; stair.add(plate);
    stair.position.y = baseY; scene.add(stair);

    const COUNT = small ? 350 : 800, pos = new Float32Array(COUNT * 3), seed = new Float32Array(COUNT), size = new Float32Array(COUNT);
    for (let i = 0; i < COUNT; i++) { const r = 0.8 + Math.random() * 5.5, a = Math.random() * Math.PI * 2; pos[i * 3] = Math.cos(a) * r; pos[i * 3 + 1] = Math.random() * 12 - 4; pos[i * 3 + 2] = Math.sin(a) * r; seed[i] = Math.random(); size[i] = .5 + Math.random() * 1.8; }
    const pg = new THREE.BufferGeometry();
    pg.setAttribute('position', new THREE.BufferAttribute(pos, 3)); pg.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1)); pg.setAttribute('aSize', new THREE.BufferAttribute(size, 1));
    const pm = new THREE.ShaderMaterial({
      transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, uniforms: { uTime: { value: 0 }, uPx: { value: renderer.getPixelRatio() } },
      vertexShader: `uniform float uTime,uPx;attribute float aSeed,aSize;varying float vF;
        void main(){vec3 p=position;float sp=.25+aSeed*.7;p.y=-4.+mod(position.y+4.+uTime*sp,12.);p.x+=sin(uTime*.6+aSeed*40.)*.2;p.z+=cos(uTime*.5+aSeed*30.)*.2;
        vec4 mv=modelViewMatrix*vec4(p,1.);gl_Position=projectionMatrix*mv;gl_PointSize=aSize*uPx*38./-mv.z;vF=.45+.55*sin(uTime*(2.+aSeed*4.)+aSeed*60.);}`,
      fragmentShader: `varying float vF;void main(){float d=length(gl_PointCoord-.5);float a=smoothstep(.5,.0,d);vec3 c=mix(vec3(1.,.32,.04),vec3(1.,.82,.5),a*a);gl_FragColor=vec4(c*2.2,a*a*vF);}`
    });
    const sparks = new THREE.Points(pg, pm); sparks.frustumCulled = false; scene.add(sparks);

    const composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));
    const bloom = new UnrealBloomPass(new THREE.Vector2(512, 512), small ? .45 : .7, .6, .95); composer.addPass(bloom); composer.addPass(new OutputPass());

    const sideX = { right: 2.7, left: -2.7, center: 0 }[root.dataset.side] ?? 2.7;
    let heroX = sideX, heroY = 0, ready = false;
    const layout = () => {
      const w = canvas.clientWidth || innerWidth, h = canvas.clientHeight || innerHeight;
      renderer.setSize(w, h, false); composer.setSize(w, h); camera.aspect = w / h;
      if (w / h > 1.1) { heroX = sideX; heroY = 0; } else { heroX = 0; heroY = 2.1; }
      camera.updateProjectionMatrix();
    };
    layout(); new ResizeObserver(layout).observe(canvas); addEventListener('resize', layout);

    const est = new THREE.Vector3(0, 1.6, 12.5), center = new THREE.Vector3();
    const PR = 3.5, TURNS = 2.3, y0 = baseY + .6, y1 = baseY + H + 1.2;
    const pathAt = (u, out) => { const a = u * TURNS * Math.PI * 2 + .7; return out.set(PR * Math.cos(a), y0 + u * (y1 - y0), -PR * Math.sin(a)); };
    const A = new THREE.Vector3(), L = new THREE.Vector3(), L2 = new THREE.Vector3();
    let sp = 0, spin = 0, t = 0, mx = 0, my = 0, onScreen = true;
    const clock = new THREE.Clock();
    new IntersectionObserver((en) => { onScreen = en[0].isIntersecting; }, { rootMargin: '100px' }).observe(root);

    function frame() {
      requestAnimationFrame(frame);
      const dt = Math.min(clock.getDelta(), .05); t += dt;
      if (!onScreen || document.hidden) return;
      const h = root.__ms || { p: 0, split: .2, ride: false };
      const ride = h.ride && !reduce;
      sp += ((ride ? h.p : 0) - sp) * (reduce ? 1 : .07);
      mx += (MS.mx - mx) * .05; my += (MS.my - my) * .05;
      const split = h.split || .2;
      const e = ride ? sm(clamp01(sp / split)) : 0, u = ride ? clamp01((sp - split) / (1 - split)) : 0;
      pathAt(u, A);
      camera.position.lerpVectors(est, A, e);
      camera.position.x += mx * .5 * (1 - e * .6); camera.position.y += -my * .3;
      L.set(0, 0, 0); L2.set(0, A.y + .6 - u * 1.8, 0); L.lerp(L2, e); camera.lookAt(L);
      const fov = 34 + e * 26; if (Math.abs(camera.fov - fov) > .05) { camera.fov = fov; camera.updateProjectionMatrix(); }
      stair.position.x = heroX * (1 - e); stair.position.y = baseY + heroY * (1 - e);
      spin += reduce ? 0 : dt * .22;
      stair.rotation.y = spin + (ride ? sp * 3.2 : (h.p || 0) * 1.2);
      warm.position.set(0, A.y, 0); warm.intensity = 12 + Math.sin(t * 6) * 3;
      pm.uniforms.uTime.value = t;
      composer.render();
      if (!ready) { ready = true; MS.glReady = true; }
    }
    frame();
    setTimeout(() => { if (!ready) MS.glReady = true; }, 3000);
  } catch (err) {
    console.warn('WebGL scene unavailable, using static background', err);
    root.classList.add('no-gl'); canvas.style.display = 'none'; MS.glReady = true;
  }
}
const start = () => document.querySelectorAll('.ms-3d[data-gl="1"]').forEach(build);
start();
document.addEventListener('ms:scan', start);
