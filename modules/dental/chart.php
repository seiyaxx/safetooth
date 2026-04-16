<?php
require_once __DIR__ . '/../../config/config.php';
require_roles(['Admin','Dentist','Staff']);
$user = current_user();
$pageTitle = '3D Dental Charting';
$patients = $pdo->query("SELECT id, CONCAT(first_name,' ',last_name) AS full_name FROM patients ORDER BY first_name, last_name")->fetchAll();
$patientId = (int)($_GET['patient_id'] ?? ($patients[0]['id'] ?? 0));
$patient = null;
if ($patientId) {
    $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
    $stmt->execute([$patientId]);
    $patient = $stmt->fetch();
}
include __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <div class="toolbar">
        <div>
            <h3>3D Interactive Tooth Visualization</h3>
            <p class="muted">Rotate, zoom, and click each tooth to update conditions and planned procedures. Changes are linked directly to the patient record.</p>
        </div>
        <form method="GET" class="inline-form">
            <select name="patient_id" onchange="this.form.submit()">
                <?php foreach($patients as $p): ?><option value="<?= $p['id'] ?>" <?= $patientId === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['full_name']) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <?php if ($patient): ?>
    <div class="three-wrap">
        <div class="card" style="padding:0; overflow:hidden;">
            <canvas id="toothCanvas"></canvas>
            <div class="tooth-legend" style="padding:16px;">
                <div class="legend-item"><span class="color-dot" style="background:#f4f8ff"></span>Healthy</div>
                <div class="legend-item"><span class="color-dot" style="background:#ff6b6b"></span>Decayed</div>
                <div class="legend-item"><span class="color-dot" style="background:#4c92ff"></span>Filled</div>
                <div class="legend-item"><span class="color-dot" style="background:#a0aec0"></span>Missing / Extracted</div>
            </div>
        </div>
        <div class="card">
            <h3>Tooth Details</h3>
            <p class="muted">Patient: <?= e($patient['first_name'].' '.$patient['last_name']) ?></p>
            <form id="toothForm">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="patient_id" value="<?= $patientId ?>">
                <input type="hidden" name="tooth_number" id="tooth_number">
                <label>Tooth Number</label>
                <input type="text" id="tooth_label" readonly>
                <label>Condition</label>
                <select name="condition_status" id="condition_status">
                    <option value="healthy">healthy</option>
                    <option value="decayed">decayed</option>
                    <option value="filled">filled</option>
                    <option value="missing">missing</option>
                    <option value="extracted">extracted</option>
                </select>
                <label>Planned Procedure / Notes</label>
                <textarea name="notes" id="tooth_notes" rows="4"></textarea>
                <label>Condition Date</label>
                <input type="date" name="condition_date" id="condition_date" value="<?= date('Y-m-d') ?>">
                <div class="flex" style="margin-top:16px;">
                    <button type="submit">Save Tooth Condition</button>
                </div>
            </form>
            <div style="margin-top:20px;">
                <h4>Historical Changes</h4>
                <div id="historyPanel" class="notification-list"><p class="muted">Select a tooth to load its history.</p></div>
            </div>
        </div>
    </div>
    <?php else: ?><p>No patients found. Please create a patient first.</p><?php endif; ?>
</section>
<script>
const patientId = <?= (int)$patientId ?>;
const canvas = document.getElementById('toothCanvas');
if (canvas) {
  const renderer = new THREE.WebGLRenderer({canvas, antialias:true, alpha:true});
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(45, canvas.clientWidth / canvas.clientHeight, 0.1, 1000);
  const raycaster = new THREE.Raycaster();
  const mouse = new THREE.Vector2();
  const teeth = [];
  const conditionColors = { healthy: 0xf4f8ff, decayed: 0xff6b6b, filled: 0x4c92ff, missing: 0xa0aec0, extracted: 0x5f6b7a };
  renderer.setSize(canvas.clientWidth, canvas.clientHeight, false);
  camera.position.set(0, 4, 18);
  scene.add(new THREE.AmbientLight(0xffffff, 1.2));
  const dirLight = new THREE.DirectionalLight(0xffffff, 1.1); dirLight.position.set(5, 10, 8); scene.add(dirLight);
  const upperY = 2.2, lowerY = -2.2;

  function createTooth(number, x, y, z) {
    const geometry = new THREE.BoxGeometry(0.9, 1.7, 0.85);
    const material = new THREE.MeshStandardMaterial({color: conditionColors.healthy, metalness: 0.1, roughness: 0.25});
    const tooth = new THREE.Mesh(geometry, material);
    tooth.position.set(x, y, z);
    tooth.rotation.z = y > 0 ? 0.08 : -0.08;
    tooth.userData = { tooth_number: number, condition_status: 'healthy', notes: '' };
    scene.add(tooth);
    teeth.push(tooth);
  }

  let n = 1;
  for (let i = 0; i < 16; i++) createTooth(n++, -7.5 + i, upperY + Math.sin(i/15*Math.PI)*0.9, 0);
  for (let i = 0; i < 16; i++) createTooth(n++, 7.5 - i, lowerY - Math.sin(i/15*Math.PI)*0.9, 0);

  const controls = { dragging:false, prevX:0, prevY:0, zoom:18, rotX:0.12, rotY:0 };
  canvas.addEventListener('wheel', e => { e.preventDefault(); controls.zoom = Math.min(30, Math.max(10, controls.zoom + e.deltaY * 0.01)); });
  canvas.addEventListener('mousedown', e => { controls.dragging = true; controls.prevX = e.clientX; controls.prevY = e.clientY; });
  window.addEventListener('mouseup', () => controls.dragging = false);
  window.addEventListener('mousemove', e => {
    if (!controls.dragging) return;
    controls.rotY += (e.clientX - controls.prevX) * 0.01;
    controls.rotX += (e.clientY - controls.prevY) * 0.005;
    controls.prevX = e.clientX; controls.prevY = e.clientY;
  });

  function animate() {
    requestAnimationFrame(animate);
    scene.rotation.y = controls.rotY;
    scene.rotation.x = controls.rotX;
    camera.position.z += (controls.zoom - camera.position.z) * 0.1;
    renderer.render(scene, camera);
  }
  animate();

  function recolor(tooth, condition) {
    tooth.userData.condition_status = condition;
    tooth.material.color.setHex(conditionColors[condition] || conditionColors.healthy);
  }

  async function preloadConditions() {
    const res = await fetch(`${window.BASE_URL}/ajax/get_tooth.php?patient_id=${patientId}&all=1`);
    const data = await res.json();
    (data.items || []).forEach(item => {
      const tooth = teeth.find(t => t.userData.tooth_number == item.tooth_number);
      if (tooth) {
        tooth.userData.notes = item.notes || '';
        recolor(tooth, item.condition_status || 'healthy');
      }
    });
  }
  preloadConditions();

  async function loadTooth(tooth) {
    document.getElementById('tooth_number').value = tooth.userData.tooth_number;
    document.getElementById('tooth_label').value = 'Tooth #' + tooth.userData.tooth_number;
    const res = await fetch(`${window.BASE_URL}/ajax/get_tooth.php?patient_id=${patientId}&tooth_number=${tooth.userData.tooth_number}`);
    const data = await res.json();
    document.getElementById('condition_status').value = data.current?.condition_status || tooth.userData.condition_status || 'healthy';
    document.getElementById('tooth_notes').value = data.current?.notes || tooth.userData.notes || '';
    document.getElementById('condition_date').value = new Date().toISOString().slice(0,10);
    const historyPanel = document.getElementById('historyPanel');
    if (data.history?.length) {
      historyPanel.innerHTML = data.history.map(item => `<div class="notification-item"><strong>${item.condition_status}</strong><div>${item.notes || 'No notes'}</div><small class="muted">${item.changed_at} by ${item.changed_by_name || 'System'}</small></div>`).join('');
    } else {
      historyPanel.innerHTML = '<p class="muted">No history yet for this tooth.</p>';
    }
  }

  canvas.addEventListener('click', async (event) => {
    const rect = canvas.getBoundingClientRect();
    mouse.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
    mouse.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(mouse, camera);
    const intersects = raycaster.intersectObjects(teeth);
    if (intersects.length) {
      await loadTooth(intersects[0].object);
    }
  });

  document.getElementById('toothForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = new FormData(e.target);
    const res = await fetch(`${window.BASE_URL}/ajax/save_tooth.php`, { method:'POST', body: form });
    const data = await res.json();
    alert(data.message);
    const tooth = teeth.find(t => t.userData.tooth_number == form.get('tooth_number'));
    if (tooth) { tooth.userData.notes = form.get('notes'); recolor(tooth, form.get('condition_status')); loadTooth(tooth); }
  });
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
