<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/import_paste_lib.php';
requireLogin();
requireModuleAccess('appointments');

$generatedSql = '';
$resultMessage = null;
$resultType = 'success';
$rowCount = 0;
$dataLines = 0;
$skipped = 0;
$parseErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'execute');

    if (!isset($_FILES['csv_file']) || (int) ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $resultMessage = 'Selecciona un archivo CSV.';
        $resultType = 'error';
    } elseif ((int) $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $resultMessage = 'Error al subir el archivo (codigo ' . (int) $_FILES['csv_file']['error'] . ').';
        $resultType = 'error';
    } else {
        $name = (string) ($_FILES['csv_file']['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            $resultMessage = 'Solo archivos .csv o .txt';
            $resultType = 'error';
        } else {
            $tmp = (string) $_FILES['csv_file']['tmp_name'];
            $parsed = pasteParseCsvFile($tmp);
            $rows = $parsed['rows'];
            $rowCount = count($rows);
            $dataLines = (int) $parsed['data_lines'];
            $skipped = (int) $parsed['skipped'];
            $parseErrors = $parsed['errors'];

            if ($rows === []) {
                $resultMessage = 'No se importaron filas validas.';
                if ($parseErrors !== []) {
                    $resultMessage .= ' ' . implode(' ', array_slice($parseErrors, 0, 5));
                } else {
                    $resultMessage .= ' Revisa encabezados y formato de fecha (dia/mes/anio, ej. 1/6/2026).';
                }
                $resultType = 'error';
            } elseif ($action === 'preview') {
                $generatedSql = pasteBuildFullSql($rows);
                $resultMessage = 'Vista previa: ' . $rowCount . ' cita(s) desde ' . $dataLines . ' linea(s) del CSV.';
                if ($skipped > 0) {
                    $resultMessage .= ' Omitidas: ' . $skipped . '.';
                }
                $resultType = 'success';
            } elseif ($action === 'execute') {
                $out = pasteExecuteImport($conn, $rows);
                $generatedSql = $out['sql'];
                $resultMessage = $out['message'];
                if ($skipped > 0) {
                    $resultMessage .= ' Lineas omitidas: ' . $skipped . '.';
                }
                $resultType = $out['ok'] ? 'success' : 'error';
            }
        }
    }
}

$plantillaUrl = 'sql/plantilla_import_servicios.csv';

require 'includes/header.php';
?>
<section class="card">
    <h2>Importar servicios desde CSV</h2>
    <p>Sube un archivo <strong>CSV separado por comas</strong> (exportado desde Excel: Guardar como → CSV UTF-8).</p>
    <ul>
        <li><strong>staff_id</strong> = 5 · <strong>created_by</strong> = 1</li>
        <li>Fecha en formato <strong>dia/mes/anio</strong> (ej. <code>1/6/2026</code> = 1 de junio)</li>
        <li>1 fila CSV = 1 cita (+ pago, excepto forma de pago <code>pendiente</code>)</li>
        <li>Placa o telefono repetido: reutiliza cliente, <strong>igual crea cita y pago</strong></li>
        <li><a href="<?= e($plantillaUrl) ?>" download>Descargar plantilla CSV</a></li>
    </ul>

    <form method="post" enctype="multipart/form-data">
        <label>Archivo CSV</label>
        <input type="file" name="csv_file" accept=".csv,.txt,text/csv" required>
        <div style="display:flex;gap:12px;margin-top:12px;flex-wrap:wrap;">
            <button type="submit" name="action" value="preview">Vista previa SQL</button>
            <button type="submit" name="action" value="execute" class="btn-secondary" onclick="return confirm('¿Importar ' + (document.querySelector('[name=csv_file]').files[0]?.name || 'CSV') + ' a la base de datos?');">Importar ahora</button>
        </div>
    </form>

    <?php if ($resultMessage): ?>
        <div class="alert <?= e($resultType) ?>" style="margin-top:16px;"><?= e($resultMessage) ?></div>
    <?php endif; ?>

    <?php if ($parseErrors !== []): ?>
        <details style="margin-top:12px;">
            <summary>Detalle de lineas omitidas (<?= (int) $skipped ?>)</summary>
            <ul>
                <?php foreach ($parseErrors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </details>
    <?php endif; ?>

    <?php if ($generatedSql !== ''): ?>
        <h3 style="margin-top:24px;">SQL <?= $rowCount > 0 ? '(' . $rowCount . ' filas)' : '' ?></h3>
        <textarea readonly rows="20" style="width:100%;font-family:monospace;font-size:11px;"><?= e($generatedSql) ?></textarea>
    <?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
