<?php
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?ruta=login');
    exit;
}
$uid = (int)$_SESSION['usuario']['id'];

function tiposEmpresa($mysqli, $empresa_id)
{
    $q = $mysqli->prepare("SELECT rt.id, rt.nombre FROM empresa_tipos et 
        JOIN residuo_tipos rt ON rt.id = et.tipo_id
        WHERE et.empresa_id=? ORDER BY rt.id");
    $q->bind_param('i', $empresa_id);
    $q->execute();
    return $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Empresas + tipos para los cards
$empRes = $mysqli->query("SELECT e.id, e.nombre, e.ciudad_base,
  GROUP_CONCAT(rt.nombre ORDER BY rt.id SEPARATOR ',') AS tipos
  FROM empresas e
  LEFT JOIN empresa_tipos et ON et.empresa_id=e.id
  LEFT JOIN residuo_tipos rt ON rt.id=et.tipo_id
  WHERE e.activo=1
  GROUP BY e.id
  ORDER BY e.nombre");
$empresas = $empRes->fetch_all(MYSQLI_ASSOC);

// Para el select de empresas (mismo dataset)
?>
<div class="page-toolbar">
    <a class="btn-back btn-back--sm" href="index.php?ruta=inicio">← Atrás</a>
</div>

<div class="page page-narrow">
    <div class="dash-header">
        <div class="dash-title">Programar Recolección</div>
    </div>

    <!-- Cards de empresas -->
    <div class="providers-grid" style="grid-template-columns: repeat(4,1fr);">
        <?php foreach ($empresas as $e): ?>
            <a class="prov-card js-pick-empresa" href="#form" data-id="<?= (int)$e['id'] ?>">
                <div class="prov-body">
                    <img class="prov-img" src="assets/img/logo.png" alt="Empresa">
                    <div class="prov-name"><?= htmlspecialchars($e['nombre']) ?></div>
                    <div class="prov-list-title">Recolección de:</div>
                    <ul class="prov-list">
                        <?php
                        $tipos = array_filter(array_map('trim', explode(',', (string)$e['tipos'])));
                        foreach ($tipos as $t) echo '<li>' . htmlspecialchars($t) . '</li>';
                        if (!$tipos) echo '<li>No configurado</li>';
                        ?>
                    </ul>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <hr class="inner-divider" id="form">

    <!-- Formulario -->
    <form class="prog-form" action="index.php?ruta=guardar_programacion" method="post" enctype="multipart/form-data">
        <div class="form-row">
            <div class="form-col">
                <label class="form-label">Servicio ofrecido por (empresa)</label>
                <select name="empresa_id" id="empresa_id" required>
                    <option value="">Seleccionar Empresa</option>
                    <?php foreach ($empresas as $e): ?>
                        <option value="<?= (int)$e['id'] ?>">
                            <?= htmlspecialchars($e['nombre']) . ' — ' . htmlspecialchars($e['ciudad_base'] ?: 'Ciudad') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-col">
                <label class="form-label">Tipo de recolección</label>
                <select name="tipo_id" id="tipo_id">
                    <option value="">Selecciona un tipo</option>
                </select>
                <small id="tipo_note" style="color:#475;display:none;">Esta empresa atiende únicamente: <b id="tipo_unico_txt"></b></small>
            </div>

            <div class="form-col">
                <label class="form-label">Fecha</label>
                <input type="date" name="fecha" required>
            </div>

            <div class="form-col">
                <label class="form-label">Hora preferida</label>
                <input type="time" name="hora" required>
            </div>

            <div class="form-col">
                <label class="form-label">Ciudad / Barrio</label>
                <input type="text" name="ciudad_barrio" placeholder="Ej: Ciudad Demo — Centro" required>
            </div>

            <div class="form-col">
                <label class="form-label">Dirección del servicio</label>
                <input type="text" name="direccion" placeholder="Calle / Carrera / Nº" required>
            </div>

            <div class="form-col">
                <label class="form-label">Peso aproximado (kg)</label>
                <input type="number" step="0.1" min="0" name="peso_aprox" placeholder="Ej: 2.5">
            </div>

            <div class="form-col">
                <label class="form-label">Foto (opcional)</label>
                <input type="file" name="foto" accept="image/*">
            </div>

            <div class="form-col-full">
                <button class="btn btn-primary" type="submit">Confirmar Recolección</button>
            </div>
        </div>
    </form>
</div>

<script>
    /* Cards → seleccionar empresa */
    document.querySelectorAll('.js-pick-empresa').forEach(a => {
        a.addEventListener('click', (ev) => {
            ev.preventDefault();
            const id = a.dataset.id;
            const sel = document.getElementById('empresa_id');
            if (sel) {
                sel.value = id;
                sel.dispatchEvent(new Event('change'));
                document.getElementById('empresa_id').scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        });
    });

    /* Carga tipos por empresa y si hay solo uno lo fija */
    const empresaSel = document.getElementById('empresa_id');
    const tipoSel = document.getElementById('tipo_id');
    const tipoNote = document.getElementById('tipo_note');
    const tipoUnicoTxt = document.getElementById('tipo_unico_txt');

    async function cargarTipos(empresaId) {
        tipoSel.innerHTML = '<option value="">Selecciona un tipo</option>';
        tipoSel.disabled = true;
        tipoNote.style.display = 'none';
        tipoUnicoTxt.textContent = '';

        if (!empresaId) return;

        // Pequeño endpoint inline: devolvemos JSON desde esta misma página usando ?ajax=tipos
        try {
            const r = await fetch('vistas/programar.php?ajax=tipos&empresa=' + encodeURIComponent(empresaId), {
                cache: 'no-store'
            });
            const data = await r.json();
            if (Array.isArray(data) && data.length) {
                data.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t.id;
                    opt.textContent = t.nombre;
                    tipoSel.appendChild(opt);
                });
                tipoSel.disabled = false;

                if (data.length === 1) {
                    tipoSel.value = data[0].id;
                    tipoSel.disabled = true;
                    tipoNote.style.display = 'inline';
                    tipoUnicoTxt.textContent = data[0].nombre;
                }
            }
        } catch (e) {
            console.warn(e);
        }
    }

    empresaSel.addEventListener('change', e => cargarTipos(e.target.value));

    // Soporte AJAX (mismo archivo): devuelve tipos de una empresa
    <?php
    if (isset($_GET['ajax']) && $_GET['ajax'] === 'tipos' && isset($_GET['empresa'])) {
        header('Content-Type: application/json; charset=utf-8');
        $eid = (int)$_GET['empresa'];
        $rows = tiposEmpresa($mysqli, $eid);
        echo json_encode($rows ?: []);
        exit;
    }
    ?>
</script>