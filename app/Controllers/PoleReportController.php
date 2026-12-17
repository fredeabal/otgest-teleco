<?php

namespace App\Controllers;

use App\Libraries\OrderCatalog;
use App\Libraries\OrderLifecycle;
use App\Libraries\PoleReportCatalog;
use App\Libraries\PoleReportLifecycle;
use App\Libraries\PoleReportPdfRenderer;
use App\Libraries\SmtpMailer;
use App\Models\OrderModel;
use App\Models\PoleReportModel;

class PoleReportController extends BaseController
{
    protected PoleReportModel $reportModel;
    protected OrderModel $orderModel;
    protected PoleReportLifecycle $lifecycle;
    protected OrderLifecycle $orderLifecycle;
    protected PoleReportPdfRenderer $pdfRenderer;
    protected SmtpMailer $smtpMailer;

    public function __construct()
    {
        $this->reportModel    = new PoleReportModel();
        $this->orderModel     = new OrderModel();
        $this->lifecycle      = new PoleReportLifecycle($this->reportModel, $this->orderModel);
        $this->orderLifecycle = new OrderLifecycle($this->orderModel);
        $this->pdfRenderer    = new PoleReportPdfRenderer();
        $this->smtpMailer     = new SmtpMailer();
    }

    // ---------------------------------------------------------------------
    // Mostrar formulario de creación (desde OT o clonando poste anterior)
    // ---------------------------------------------------------------------
    public function create()
    {
        $user        = auth()->user();
        $orderIdRaw  = $this->request->getGet('order_id');
        $cloneIdRaw  = $this->request->getGet('clone_from');
        $linkedOrder = null;
        $cloneFrom   = null;

        if ($cloneIdRaw !== null && ctype_digit((string) $cloneIdRaw)) {
            $cloneLookup = $this->lifecycle->findAuthorizedReport((int) $cloneIdRaw, $user);
            if ($cloneLookup['status'] === 'ok') {
                $cloneFrom = $cloneLookup['report'];
                if (!empty($cloneFrom['ot_id'])) {
                    $orderLookup = $this->orderLifecycle->findAuthorizedOrder((int) $cloneFrom['ot_id'], $user);
                    if ($orderLookup['status'] === 'ok') {
                        $linkedOrder = $orderLookup['order'];
                    }
                }
            }
        } elseif ($orderIdRaw !== null && ctype_digit((string) $orderIdRaw)) {
            $orderLookup = $this->orderLifecycle->findAuthorizedOrder((int) $orderIdRaw, $user);
            if ($orderLookup['status'] === 'not_found') {
                return redirect()->to('orders')->with('error', 'Orden de trabajo no encontrada.');
            }
            if ($orderLookup['status'] === 'forbidden') {
                return redirect()->to('orders')->with('error', 'No tienes permisos para crear un parte en esta orden.');
            }
            $linkedOrder = $orderLookup['order'];
        }

        $report = PoleReportCatalog::defaultReportData($linkedOrder, $user, $cloneFrom);

        // Si ya existen partes en esa OT y no se indicó clone_from, proponer automáticamente el siguiente Nº de poste
        if ($linkedOrder !== null && $cloneFrom === null) {
            $existing = $this->lifecycle->findByOrder((int) $linkedOrder['ot_id'], $user);
            if (!empty($existing)) {
                $last = end($existing);
                $report['pr_pole_number'] = PoleReportCatalog::incrementPoleNumber((string) ($last['pr_pole_number'] ?? '1'));
                if (!empty($last['pr_company'])) {
                    $report['pr_company'] = $last['pr_company'];
                }
                if (!empty($last['pr_town'])) {
                    $report['pr_town'] = $last['pr_town'];
                }
                if (!empty($last['pr_province'])) {
                    $report['pr_province'] = $last['pr_province'];
                }
                if (!empty($last['pr_central'])) {
                    $report['pr_central'] = $last['pr_central'];
                }
                if (!empty($last['pr_line_number'])) {
                    $report['pr_line_number'] = $last['pr_line_number'];
                }
            }
        }

        $data = $this->buildFormViewData($report, $linkedOrder, false, $cloneFrom ? (int) $cloneFrom['pr_id'] : null);

        echo view('template/header', ['title' => 'Nuevo Parte de Postes']);
        echo view('pole_reports/form', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Guardar un nuevo parte de postes
    // ---------------------------------------------------------------------
    public function store()
    {
        $user = auth()->user();

        if (!$this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $orderId = $this->resolveAuthorizedOrderId($this->request->getPost('ot_id'), $user);
        if ($orderId === false) {
            return redirect()->back()->withInput()->with('error', 'La orden de trabajo seleccionada no es válida o no tienes permisos sobre ella.');
        }

        $payload = $this->extractReportPayload($orderId, (int) $user->id);

        // Firma manuscrita: nueva del canvas o heredada al clonar otro poste
        $signatureData = (string) $this->request->getPost('signature_data');
        $clearSig      = (string) $this->request->getPost('clear_signature') === '1';
        $cloneFromId   = $this->request->getPost('clone_from_id');

        if ($signatureData !== '') {
            $savedSig = $this->lifecycle->saveBase64Image($signatureData, PoleReportLifecycle::SUBDIR_SIGNATURES, 'sig');
            if ($savedSig !== null) {
                $payload['pr_signature_file'] = $savedSig;
            }
        } elseif (!$clearSig && $cloneFromId !== null && ctype_digit((string) $cloneFromId)) {
            $cloneLookup = $this->lifecycle->findAuthorizedReport((int) $cloneFromId, $user);
            if ($cloneLookup['status'] === 'ok' && !empty($cloneLookup['report']['pr_signature_file'])) {
                $payload['pr_signature_file'] = $this->lifecycle->copyAssetFile(
                    $cloneLookup['report']['pr_signature_file'],
                    PoleReportLifecycle::SUBDIR_SIGNATURES,
                    'sig'
                );
            }
        }

        // Imagen del mapa: subida manual (fallback) o captura desde el editor Leaflet
        $mapFileResult = $this->handleMapImageUpload(null);
        if ($mapFileResult['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $mapFileResult['error']);
        }
        $payload['pr_map_image_file'] = $mapFileResult['filename'];

        $insertId = $this->reportModel->insert($payload);
        if (!$insertId) {
            return redirect()->back()->withInput()->with('error', 'No se pudo guardar el parte de postes.');
        }

        $saveAction = (string) $this->request->getPost('save_action');
        if ($saveAction === 'save_and_next') {
            return redirect()->to('pole-reports/create?clone_from=' . $insertId)
                ->with('message', 'Parte guardado. Datos precargados para el siguiente poste.');
        }

        if (!empty($orderId)) {
            return redirect()->to('orders/edit/' . (int) $orderId)
                ->with('message', 'Parte de seguridad en postes guardado correctamente.');
        }

        return redirect()->to('orders')
            ->with('message', 'Parte de seguridad en postes guardado correctamente.');
    }

    // ---------------------------------------------------------------------
    // Mostrar formulario de edición
    // ---------------------------------------------------------------------
    public function edit($id = null)
    {
        $user   = auth()->user();
        $lookup = $this->lifecycle->findAuthorizedReport($id !== null ? (int) $id : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Parte de postes no encontrado.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para editar este parte.');
        }

        $report      = $lookup['report'];
        $linkedOrder = !empty($report['ot_id']) ? $this->orderModel->find((int) $report['ot_id']) : null;
        $data        = $this->buildFormViewData($report, $linkedOrder, true, null);

        echo view('template/header', ['title' => 'Editar Parte de Postes']);
        echo view('pole_reports/form', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Actualizar un parte existente
    // ---------------------------------------------------------------------
    public function update($id = null)
    {
        $user   = auth()->user();
        $lookup = $this->lifecycle->findAuthorizedReport($id !== null ? (int) $id : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Parte de postes no encontrado.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para modificar este parte.');
        }

        if (!$this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existing = $lookup['report'];
        $orderId  = $this->resolveAuthorizedOrderId($this->request->getPost('ot_id'), $user);
        if ($orderId === false) {
            return redirect()->back()->withInput()->with('error', 'La orden de trabajo seleccionada no es válida o no tienes permisos sobre ella.');
        }

        $payload = $this->extractReportPayload($orderId, (int) $existing['pr_usr']);

        // Firma manuscrita
        $signatureData = (string) $this->request->getPost('signature_data');
        $clearSig      = (string) $this->request->getPost('clear_signature') === '1';
        $oldSigFile    = $existing['pr_signature_file'] ?? null;

        if ($signatureData !== '') {
            $savedSig = $this->lifecycle->saveBase64Image($signatureData, PoleReportLifecycle::SUBDIR_SIGNATURES, 'sig');
            if ($savedSig !== null) {
                $payload['pr_signature_file'] = $savedSig;
                $this->lifecycle->deleteAssetFile($oldSigFile, PoleReportLifecycle::SUBDIR_SIGNATURES);
            }
        } elseif ($clearSig) {
            $this->lifecycle->deleteAssetFile($oldSigFile, PoleReportLifecycle::SUBDIR_SIGNATURES);
            $payload['pr_signature_file'] = null;
        }

        // Imagen del mapa
        $mapFileResult = $this->handleMapImageUpload($existing['pr_map_image_file'] ?? null);
        if ($mapFileResult['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $mapFileResult['error']);
        }
        if ($mapFileResult['changed']) {
            $payload['pr_map_image_file'] = $mapFileResult['filename'];
        }

        if (!$this->reportModel->update((int) $id, $payload)) {
            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el parte de postes.');
        }

        $saveAction = (string) $this->request->getPost('save_action');
        if ($saveAction === 'save_and_next') {
            return redirect()->to('pole-reports/create?clone_from=' . (int) $id)
                ->with('message', 'Parte actualizado. Datos precargados para el siguiente poste.');
        }

        if (!empty($orderId)) {
            return redirect()->to('orders/edit/' . (int) $orderId)
                ->with('message', 'Parte de seguridad actualizado correctamente.');
        }

        return redirect()->to('orders')
            ->with('message', 'Parte de seguridad actualizado correctamente.');
    }

    // ---------------------------------------------------------------------
    // Eliminar un parte y limpiar sus archivos en disco
    // ---------------------------------------------------------------------
    public function delete($id = null)
    {
        $user   = auth()->user();
        $lookup = $this->lifecycle->findAuthorizedReport($id !== null ? (int) $id : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Parte de postes no encontrado.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para eliminar este parte.');
        }

        $otId   = $lookup['report']['ot_id'] ?? null;
        $result = $this->lifecycle->deleteReport((int) $id, $user);

        if ($result['status'] !== 'ok') {
            return redirect()->to('orders')->with('error', 'No se pudo eliminar el parte.');
        }

        if (!empty($otId)) {
            return redirect()->to('orders/edit/' . (int) $otId)->with('message', 'Parte de postes eliminado.');
        }

        return redirect()->to('orders')->with('message', 'Parte de postes eliminado correctamente.');
    }

    // ---------------------------------------------------------------------
    // Descargar o previsualizar en PDF un parte individual
    // ---------------------------------------------------------------------
    public function pdf($id = null)
    {
        $lookup = $this->lifecycle->findAuthorizedReport($id !== null ? (int) $id : null, auth()->user());

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Parte de postes no encontrado.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para descargar este parte.');
        }

        $prepared    = $this->lifecycle->prepareForRender($lookup['report']);
        $pdf         = $this->pdfRenderer->renderSingle($prepared);
        $disposition = $this->request->getGet('inline') === '1' ? 'inline' : 'attachment';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $pdf['filename'] . '"')
            ->setBody($pdf['bytes']);
    }

    // ---------------------------------------------------------------------
    // Descargar un PDF combinado con todos los partes de postes de una OT
    // ---------------------------------------------------------------------
    public function orderPdf($orderId = null)
    {
        $user   = auth()->user();
        $lookup = $this->orderLifecycle->findAuthorizedOrder($orderId !== null ? (int) $orderId : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Orden de trabajo no encontrada.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos sobre esta orden.');
        }

        $order   = $lookup['order'];
        $reports = $this->lifecycle->findByOrder((int) $order['ot_id'], $user);

        if (empty($reports)) {
            return redirect()->to('orders/edit/' . (int) $order['ot_id'])
                ->with('error', 'Esta orden todavía no tiene ningún parte de postes registrado.');
        }

        $prepared = array_map(fn (array $rep): array => $this->lifecycle->prepareForRender($rep), $reports);
        $safeNum  = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $order['ot_numero']);
        $filename = "Partes_Postes_OT_{$safeNum}.pdf";
        $pdf      = $this->pdfRenderer->renderBatch($prepared, $filename);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $pdf['filename'] . '"')
            ->setBody($pdf['bytes']);
    }

    // ---------------------------------------------------------------------
    // Enviar el parte en PDF por correo electrónico
    // ---------------------------------------------------------------------
    public function sendEmail($id = null)
    {
        $lookup = $this->lifecycle->findAuthorizedReport($id !== null ? (int) $id : null, auth()->user());

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Parte de postes no encontrado.');
        }
        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para enviar este parte.');
        }

        $emailRules = [
            'recipient_email' => [
                'rules'  => 'required|valid_email',
                'errors' => [
                    'required'    => 'Debes indicar un correo electrónico destinatario.',
                    'valid_email' => 'Por favor, introduce una dirección de correo válida.',
                ],
            ],
        ];

        if (!$this->validate($emailRules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $report    = $lookup['report'];
        $recipient = (string) $this->request->getPost('recipient_email');
        $prepared  = $this->lifecycle->prepareForRender($report);
        $pdf       = $this->pdfRenderer->renderSingle($prepared);

        $tmpDir = WRITEPATH . 'uploads';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $filepath = $tmpDir . DIRECTORY_SEPARATOR . $pdf['filename'];
        file_put_contents($filepath, $pdf['bytes']);

        $subject = 'Parte de Seguridad en Postes';
        if (!empty($report['pr_actuation_number'])) {
            $subject .= ' - Actuación ' . $report['pr_actuation_number'];
        }
        $subject .= ' (Poste ' . ($report['pr_pole_number'] ?? '1') . ')';

        $body   = view('emails/pole_report', ['report' => $report]);
        $result = $this->smtpMailer->send($recipient, $subject, $body, [
            'attachments' => [$filepath],
        ]);

        if (is_file($filepath)) {
            @unlink($filepath);
        }

        if ($result['ok']) {
            return redirect()->back()->with('message', "Parte enviado en PDF a {$recipient}.");
        }

        log_message('error', 'Fallo al enviar parte de postes por correo: ' . $result['debug']);
        return redirect()->back()->with('error', 'No se pudo enviar el correo. Revisa los Ajustes SMTP.');
    }

    // ---------------------------------------------------------------------
    // Proxy seguro same-origin para tiles de mapa (permite exportar PNG sin CORS)
    // ---------------------------------------------------------------------
    public function mapTile(string $layer, int $z, int $x, int $y)
    {
        if ($z < 0 || $z > 20 || $x < 0 || $y < 0) {
            return $this->response->setStatusCode(400);
        }

        $maxCoord = (1 << $z) - 1;
        if ($x > $maxCoord || $y > $maxCoord) {
            return $this->response->setStatusCode(400);
        }

        $url = match ($layer) {
            'osm'  => "https://tile.openstreetmap.org/{$z}/{$x}/{$y}.png",
            'esri' => "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{$z}/{$y}/{$x}",
            'ign'  => "https://www.ign.es/wmts/pnoa-ma?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=OI.OrthoimageCoverage&STYLE=default&TILEMATRIXSET=GoogleMapsCompatible&TILEMATRIX={$z}&TILEROW={$y}&TILECOL={$x}&FORMAT=image/jpeg",
            default => null,
        };

        if ($url === null) {
            return $this->response->setStatusCode(404);
        }

        $defaultMime = $layer === 'osm' ? 'image/png' : 'image/jpeg';

        try {
            $client   = \Config\Services::curlrequest(['timeout' => 8, 'http_errors' => false]);
            $upstream = $client->get($url, [
                'headers' => [
                    'User-Agent' => 'OtGest/2.0 (PoleReportMapProxy)',
                    'Accept'     => 'image/png,image/jpeg,image/*;q=0.8',
                ],
            ]);

            $status = $upstream->getStatusCode();
            if ($status !== 200) {
                return $this->response->setStatusCode($status);
            }

            $contentType = $upstream->getHeaderLine('Content-Type') ?: $defaultMime;

            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Cache-Control', 'public, max-age=86400')
                ->setBody((string) $upstream->getBody());
        } catch (\Throwable $e) {
            log_message('warning', 'PoleReportController::mapTile error: ' . $e->getMessage());
            return $this->response->setStatusCode(502);
        }
    }

    // ---------------------------------------------------------------------
    // Proxy seguro de geocodificación (Nominatim OSM) para centrar el mapa
    // ---------------------------------------------------------------------
    public function geocode()
    {
        $q = trim((string) $this->request->getGet('q'));
        if ($q === '' || mb_strlen($q) < 3) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Introduce una dirección más específica.']);
        }

        try {
            $client   = \Config\Services::curlrequest(['timeout' => 8, 'http_errors' => false]);
            $upstream = $client->get('https://nominatim.openstreetmap.org/search', [
                'query' => [
                    'q'              => $q,
                    'format'         => 'json',
                    'limit'          => 1,
                    'countrycodes'   => 'es',
                    'addressdetails' => 1,
                ],
                'headers' => [
                    'User-Agent'      => 'OtGest/2.0 (PoleReportGeocoder)',
                    'Accept-Language' => 'es',
                ],
            ]);

            if ($upstream->getStatusCode() !== 200) {
                return $this->response->setJSON(['ok' => false, 'message' => 'No se pudo consultar el servicio de direcciones.']);
            }

            $results = json_decode((string) $upstream->getBody(), true);
            if (!is_array($results) || empty($results[0]['lat']) || empty($results[0]['lon'])) {
                return $this->response->setJSON(['ok' => false, 'message' => 'No se encontró esa dirección en el mapa.']);
            }

            $first = $results[0];
            $addr  = is_array($first['address'] ?? null) ? $first['address'] : [];

            return $this->response->setJSON([
                'ok'           => true,
                'lat'          => (float) $first['lat'],
                'lng'          => (float) $first['lon'],
                'display_name' => (string) ($first['display_name'] ?? $q),
                'town'         => (string) ($addr['town'] ?? $addr['village'] ?? $addr['city'] ?? $addr['municipality'] ?? ''),
                'province'     => (string) ($addr['province'] ?? $addr['county'] ?? $addr['state'] ?? ''),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', 'PoleReportController::geocode error: ' . $e->getMessage());
            return $this->response->setJSON(['ok' => false, 'message' => 'Error de conexión al geocodificar la dirección.']);
        }
    }

    // ---------------------------------------------------------------------
    // Reglas de validación centralizadas en backend (mensajes en español)
    // ---------------------------------------------------------------------
    private function validationRules(): array
    {
        return [
            'pr_company' => [
                'label'  => 'empresa',
                'rules'  => 'required|max_length[120]',
                'errors' => [
                    'required' => 'Debes indicar el nombre de la empresa.',
                ],
            ],
            'pr_pole_type' => [
                'label'  => 'tipo de poste',
                'rules'  => 'required|in_list[madera,hormigon,fibra]',
                'errors' => [
                    'required' => 'Selecciona el tipo de poste.',
                    'in_list'  => 'El tipo de poste seleccionado no es válido.',
                ],
            ],
            'pr_pole_number' => [
                'label'  => 'nº de poste',
                'rules'  => 'required|max_length[40]',
                'errors' => [
                    'required' => 'Indica el número o rango de postes (ej: 1 o 1-3).',
                ],
            ],
            'pr_address' => [
                'label'  => 'dirección',
                'rules'  => 'required|max_length[255]',
                'errors' => [
                    'required' => 'La dirección del trabajo es obligatoria.',
                ],
            ],
            'pr_date' => [
                'label'  => 'fecha',
                'rules'  => 'required|max_length[20]',
                'errors' => [
                    'required' => 'La fecha del parte es obligatoria.',
                ],
            ],
            'pr_weather_ok' => [
                'label'  => 'climatología adecuada',
                'rules'  => 'required|in_list[SI,NO]',
            ],
            'pr_work_description' => [
                'label'  => 'trabajo a realizar',
                'rules'  => 'required|max_length[150]',
                'errors' => [
                    'required' => 'Indica el trabajo a realizar.',
                ],
            ],
            'pr_pole_status' => [
                'label'  => 'estado del poste',
                'rules'  => 'required|in_list[BUENO,MALO]',
            ],
            'pr_access_method' => [
                'label'  => 'medio de acceso',
                'rules'  => 'required|in_list[PEMP,ESCALERA_PATAS,ESCALERA,TREPADORES,ESTRIBOS,HERRAMIENTA_ESPECIAL]',
            ],
            'pr_signer_name' => [
                'label' => 'nombre del firmante',
                'rules' => 'permit_empty|max_length[150]',
            ],
            'pr_signer_dni' => [
                'label' => 'DNI del firmante',
                'rules' => 'permit_empty|max_length[30]',
            ],
        ];
    }

    // ---------------------------------------------------------------------
    // Verificar que la OT vinculada existe y pertenece al alcance del usuario
    // ---------------------------------------------------------------------
    private function resolveAuthorizedOrderId($rawOrderId, ?object $user)
    {
        if ($rawOrderId === null || trim((string) $rawOrderId) === '') {
            return null;
        }

        if (!ctype_digit((string) $rawOrderId)) {
            return false;
        }

        $lookup = $this->orderLifecycle->findAuthorizedOrder((int) $rawOrderId, $user);

        return $lookup['status'] === 'ok' ? (int) $rawOrderId : false;
    }

    // ---------------------------------------------------------------------
    // Extraer y normalizar el payload completo del formulario
    // ---------------------------------------------------------------------
    private function extractReportPayload(?int $orderId, int $ownerId): array
    {
        $post      = $this->request->getPost();
        $workers   = PoleReportCatalog::normalizeWorkers(is_array($post['workers'] ?? null) ? $post['workers'] : []);
        $checklist = PoleReportCatalog::normalizeChecklist($post);
        $mapData   = PoleReportCatalog::normalizeMapData((string) ($post['map_data_json'] ?? ''));

        $parsedDate = OrderCatalog::parseDisplayDate((string) ($post['pr_date'] ?? '')) ?: date('Y-m-d');
        $town       = trim((string) ($post['pr_town'] ?? ''));
        $signPlace  = trim((string) ($post['pr_sign_place'] ?? ''));

        return [
            'ot_id'                   => $orderId,
            'pr_usr'                  => $ownerId,
            'pr_company'              => trim((string) ($post['pr_company'] ?? '')),
            'pr_operator'             => trim((string) ($post['pr_operator'] ?? '')) ?: null,
            'pr_unit'                 => trim((string) ($post['pr_unit'] ?? '')) ?: null,
            'pr_actuation_number'     => trim((string) ($post['pr_actuation_number'] ?? '')) ?: null,
            'pr_pole_type'            => (string) ($post['pr_pole_type'] ?? 'madera'),
            'pr_pole_number'          => trim((string) ($post['pr_pole_number'] ?? '1')),
            'pr_line_number'          => trim((string) ($post['pr_line_number'] ?? '')) ?: null,
            'pr_address'              => trim((string) ($post['pr_address'] ?? '')),
            'pr_town'                 => $town ?: null,
            'pr_province'             => trim((string) ($post['pr_province'] ?? '')) ?: null,
            'pr_central'              => trim((string) ($post['pr_central'] ?? '')) ?: null,
            'pr_date'                 => $parsedDate,
            'pr_time'                 => trim((string) ($post['pr_time'] ?? '')) ?: null,
            'pr_weather_ok'           => (string) ($post['pr_weather_ok'] ?? 'SI'),
            'pr_work_description'     => trim((string) ($post['pr_work_description'] ?? '')),
            'pr_work_height'          => trim((string) ($post['pr_work_height'] ?? '')) ?: null,
            'pr_pole_status'          => (string) ($post['pr_pole_status'] ?? 'BUENO'),
            'pr_access_method'        => (string) ($post['pr_access_method'] ?? 'ESCALERA_PATAS'),
            'pr_access_justification' => trim((string) ($post['pr_access_justification'] ?? '')) ?: null,
            'pr_workers_json'         => json_encode($workers, JSON_UNESCAPED_UNICODE),
            'pr_checklist_json'       => json_encode($checklist, JSON_UNESCAPED_UNICODE),
            'pr_observations'         => trim((string) ($post['pr_observations'] ?? '')) ?: null,
            'pr_emergency_service'    => trim((string) ($post['pr_emergency_service'] ?? '')) ?: 'Servicio de Ambulancias / Emergencias',
            'pr_emergency_phone'      => trim((string) ($post['pr_emergency_phone'] ?? '')) ?: '112',
            'pr_sign_place'           => $signPlace !== '' ? $signPlace : ($town ?: null),
            'pr_signer_name'          => trim((string) ($post['pr_signer_name'] ?? '')) ?: null,
            'pr_signer_dni'           => strtoupper(trim((string) ($post['pr_signer_dni'] ?? ''))) ?: null,
            'pr_include_instructions' => !empty($post['pr_include_instructions']) ? 1 : 0,
            'pr_map_data_json'        => $mapData !== null ? json_encode($mapData, JSON_UNESCAPED_UNICODE) : null,
            'pr_map_notes'            => trim((string) ($post['pr_map_notes'] ?? '')) ?: null,
        ];
    }

    // ---------------------------------------------------------------------
    // Procesar imagen del mapa (subida manual o captura automática en base64)
    // ---------------------------------------------------------------------
    private function handleMapImageUpload(?string $existingFile): array
    {
        $clearMap = (string) $this->request->getPost('clear_map_image') === '1';

        $uploaded = $this->request->getFile('map_image_upload');
        if ($uploaded && $uploaded->isValid() && !$uploaded->hasMoved()) {
            $uploadRules = [
                'map_image_upload' => [
                    'label' => 'Imagen del mapa',
                    'rules' => [
                        'uploaded[map_image_upload]',
                        'is_image[map_image_upload]',
                        'mime_in[map_image_upload,image/jpg,image/jpeg,image/png,image/webp]',
                        'max_size[map_image_upload,5120]',
                    ],
                ],
            ];

            if (!$this->validate($uploadRules)) {
                return ['changed' => false, 'filename' => $existingFile, 'error' => 'La imagen del mapa debe ser JPG, PNG o WEBP de máximo 5 MB.'];
            }

            $targetDir = $this->lifecycle->getUploadsDir(PoleReportLifecycle::SUBDIR_MAPS);
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $newName = 'map_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . strtolower($uploaded->getExtension() ?: 'png');
            $uploaded->move($targetDir, $newName);
            $this->lifecycle->deleteAssetFile($existingFile, PoleReportLifecycle::SUBDIR_MAPS);

            return ['changed' => true, 'filename' => $newName, 'error' => null];
        }

        $mapImageData = (string) $this->request->getPost('map_image_data');
        if ($mapImageData !== '') {
            $savedMap = $this->lifecycle->saveBase64Image($mapImageData, PoleReportLifecycle::SUBDIR_MAPS, 'map');
            if ($savedMap !== null) {
                $this->lifecycle->deleteAssetFile($existingFile, PoleReportLifecycle::SUBDIR_MAPS);
                return ['changed' => true, 'filename' => $savedMap, 'error' => null];
            }
        }

        if ($clearMap && $existingFile !== null) {
            $this->lifecycle->deleteAssetFile($existingFile, PoleReportLifecycle::SUBDIR_MAPS);
            return ['changed' => true, 'filename' => null, 'error' => null];
        }

        return ['changed' => false, 'filename' => $existingFile, 'error' => null];
    }

    // ---------------------------------------------------------------------
    // Construir datos compartidos para el formulario de creación / edición
    // ---------------------------------------------------------------------
    private function buildFormViewData(array $report, ?array $linkedOrder, bool $isEdit, ?int $cloneFromId): array
    {
        // Lista de técnicos activos para selector rápido de cuadrilla (con DNI)
        $usersProvider = auth()->getProvider();
        $activeUsers   = $usersProvider
            ->groupStart()
            ->where('status !=', 'banned')
            ->orWhere('status', null)
            ->groupEnd()
            ->orderBy('username', 'ASC')
            ->findAll();

        $technicians = [];
        foreach ($activeUsers as $u) {
            $technicians[] = [
                'id'       => (int) $u->id,
                'username' => (string) $u->username,
                'name'     => trim((string) ($u->name ?? '')) !== '' ? (string) $u->name : (string) $u->username,
                'dni'      => (string) ($u->dni ?? ''),
            ];
        }

        $workers   = PoleReportCatalog::decodeJson($report['pr_workers_json'] ?? null, []);
        $checklist = array_replace_recursive(
            PoleReportCatalog::defaultChecklist(),
            PoleReportCatalog::decodeJson($report['pr_checklist_json'] ?? null, [])
        );

        return [
            'isEdit'      => $isEdit,
            'cloneFromId' => $cloneFromId,
            'report'      => $report,
            'linkedOrder' => $linkedOrder,
            'technicians' => $technicians,
            'workers'     => $workers,
            'checklist'   => $checklist,
        ];
    }
}
