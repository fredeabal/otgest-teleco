<?php

namespace App\Controllers;

use App\Libraries\MonthlyBilling;
use App\Libraries\OrderCatalog;
use App\Libraries\OrderLifecycle;
use App\Libraries\SmtpMailer;
use App\Models\OrderModel;
use App\Models\TemplateModel;
use App\Models\ImageModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\Shield\Models\UserModel;

class OrderController extends BaseController
{
    use ResponseTrait;

    protected $orderModel;
    protected $templateModel;
    protected $imageModel;
    protected OrderLifecycle $orderLifecycle;
    protected MonthlyBilling $monthlyBilling;
    protected SmtpMailer $smtpMailer;

    public function __construct()
    {
        $this->orderModel     = new OrderModel();
        $this->templateModel  = new TemplateModel();
        $this->imageModel     = new ImageModel();
        $this->orderLifecycle = new OrderLifecycle($this->orderModel, $this->imageModel);
        $this->monthlyBilling = new MonthlyBilling($this->orderModel, $this->orderLifecycle);
        $this->smtpMailer     = new SmtpMailer();
    }

    // ---------------------------------------------------------------------
    // Listar todas las órdenes
    // ---------------------------------------------------------------------
    public function index()
    {
        $search = $this->request->getGet('search');

        $query = $this->orderModel->select('ordenes.*, users.username')
                                  ->join('users', 'users.id = ordenes.ot_usr', 'left')
                                  ->orderBy('ot_fecha', 'DESC')
                                  ->orderBy('ot_id', 'DESC');
        
        if (!empty($search)) {
            // Eliminar espacios de la búsqueda del usuario
            $cleanSearch = str_replace(' ', '', $search);
            
            // Obtener la instancia de DB para escapar correctamente los caracteres especiales (%, _)
            $db = \Config\Database::connect();
            $escSearch = $db->escapeLikeString($cleanSearch);
            $likeStr = "'%" . $escSearch . "%' ESCAPE '!'";

            $query->groupStart()
                  ->where("REPLACE(ot_numero, ' ', '') LIKE $likeStr", null, false)
                  ->orWhere("REPLACE(ot_cliente, ' ', '') LIKE $likeStr", null, false)
                  ->orWhere("REPLACE(ot_direccion, ' ', '') LIKE $likeStr", null, false)
                  ->orWhere("REPLACE(ot_tipo, ' ', '') LIKE $likeStr", null, false)
                  ->orWhere("REPLACE(ot_txt, ' ', '') LIKE $likeStr", null, false)
                  ->groupEnd();
        }
        
        $estado = $this->request->getGet('estado');
        $tipo = $this->request->getGet('tipo');
        $operadora = $this->request->getGet('operadora');
        $imputada = $this->request->getGet('imputada');
        $fecha_desde = $this->request->getGet('fecha_desde');
        $fecha_hasta = $this->request->getGet('fecha_hasta');
        $usuario = null;
        $users = [];

        if (!empty($estado)) {
            $query->where('ot_estado', $estado);
        }
        
        if ($imputada !== null && $imputada !== '') {
            $query->where('ot_imputada', $imputada);
        }
        
        if (!empty($tipo)) {
            $query->where('ot_tipo', $tipo);
        }
        
        if (!empty($operadora)) {
            $query->where('ot_operadora', $operadora);
        }
        
        if (!empty($fecha_desde)) {
            $parsedDesde = OrderCatalog::parseDisplayDate($fecha_desde);
            $query->where('ot_fecha >=', $parsedDesde ?? $fecha_desde);
        }

        if (!empty($fecha_hasta)) {
            $parsedHasta = OrderCatalog::parseDisplayDate($fecha_hasta);
            $query->where('ot_fecha <=', $parsedHasta ?? $fecha_hasta);
        }

        // Si el usuario tiene permisos para ver todas (ej. es admin), cargamos la lista de usuarios y filtramos si se solicita
        if ($this->orderLifecycle->canViewAll(auth()->user())) {
            $usersModel = auth()->getProvider();
            $users = $usersModel->groupStart()
                                ->where('status !=', 'banned')
                                ->orWhere('status', null)
                                ->groupEnd()
                                ->orderBy('username', 'ASC')
                                ->findAll();

            $usuario = $this->request->getGet('usuario');
            if ($usuario !== null && $usuario !== '') {
                $query->where('ordenes.ot_usr', $usuario);
            }
        } else {
            // Si el usuario no tiene permisos para ver todas, solo ve las suyas
            $query->where('ordenes.ot_usr', auth()->user()->id);
        }

        $data['orders'] = $query->paginate(50);
        $data['pager']  = $this->orderModel->pager;
        $data['search'] = $search;
        $data['estado'] = $estado;
        $data['tipo']   = $tipo;
        $data['operadora'] = $operadora;
        $data['imputada'] = $imputada;
        $data['fecha_desde'] = $fecha_desde;
        $data['fecha_hasta'] = $fecha_hasta;
        $data['users'] = $users;
        $data['usuario'] = $usuario;

        echo view('template/header', ['title' => 'Órdenes de Trabajo']);
        echo view('orders/index', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Mostrar formulario de creación
    // ---------------------------------------------------------------------
    public function create()
    {
        if ($this->orderLifecycle->canViewAll(auth()->user())) {
            $data['templates'] = $this->templateModel->findAll();
        } else {
            $data['templates'] = $this->templateModel->where('plantilla_usr', auth()->user()->id)->findAll();
        }

        echo view('template/header', ['title' => 'Nueva Orden']);
        echo view('orders/create', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Procesar y guardar la nueva orden
    // ---------------------------------------------------------------------
    public function store()
    {
        $rules = [
            'ot_numero' => [
                'rules'  => 'required|is_unique[ordenes.ot_numero]|min_length[6]|max_length[10]',
                'errors' => [
                    'is_unique' => 'Ya existe una orden de trabajo con este número. No puedes duplicarla.'
                ]
            ],
            'ot_tipo'      => 'required',
            'ot_operadora' => 'required',
            'ot_cliente'   => 'required|min_length[5]',
            'ot_direccion' => 'required',
            'ot_contacto'  => 'permit_empty|numeric',
            'ot_txt'       => 'required',
            'ot_estado'    => 'required',
            'ot_precio'    => 'permit_empty|decimal',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $imputada = $this->request->getPost('ot_imputada') == 1 ? 1 : 0;
        $precio = $this->request->getPost('ot_precio');

        $data = [
            'ot_numero'    => $this->request->getPost('ot_numero'),
            'ot_tipo'      => $this->request->getPost('ot_tipo'),
            'ot_operadora' => $this->request->getPost('ot_operadora'),
            'ot_cliente'   => $this->request->getPost('ot_cliente'),
            'ot_contacto'  => $this->request->getPost('ot_contacto'),
            'ot_direccion' => $this->request->getPost('ot_direccion'),
            'ot_txt'       => $this->request->getPost('ot_txt'),
            'ot_estado'    => $this->request->getPost('ot_estado'),
            'ot_imputada'  => $imputada,
            'ot_fecha'     => OrderCatalog::parseDisplayDate($this->request->getPost('ot_fecha')) ?: date('Y-m-d'),
            'ot_usr'       => auth()->user()->id,
            'ot_precio'    => !empty($precio) ? floatval($precio) : 0.00,
        ];

        $newOrderId = $this->orderModel->insert($data);
        if ($newOrderId) {
            if ($this->request->getPost('after_save') === 'pole_report') {
                return redirect()->to('pole-reports/create?order_id=' . $newOrderId)
                    ->with('message', 'Orden creada. Ahora puedes cumplimentar el parte de seguridad en postes.');
            }

            return redirect()->to('orders')->with('message', 'Orden creada exitosamente');
        }

        return redirect()->back()->withInput()->with('error', 'Error al crear la orden');
    }

    // ---------------------------------------------------------------------
    // Editar / gestionar orden de trabajo (ficha unificada)
    // ---------------------------------------------------------------------
    public function edit($id = null)
    {
        $user   = auth()->user();
        $lookup = $this->orderLifecycle->findAuthorizedOrder($id !== null ? (int) $id : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Registro no encontrado');
        }

        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos');
        }

        $order      = $lookup['order'];
        $canViewAll = $this->orderLifecycle->canViewAll($user);
        $adjacent   = $this->orderLifecycle->getAdjacentOrders((int) $id, $user);

        $data['order']                 = $order;
        $data['images']                = $this->orderLifecycle->getEvidences((int) $id);
        $data['poleReports']           = (new \App\Libraries\PoleReportLifecycle())->findByOrder((int) $id, $user);
        $data['prevOrder']             = $adjacent['prev'];
        $data['nextOrder']             = $adjacent['next'];
        $data['canReassignTechnician'] = $canViewAll;

        if ($canViewAll) {
            $data['templates'] = $this->templateModel->findAll();
            $usersModel = new UserModel();
            $users = $usersModel->groupStart()
                ->where('status !=', 'banned')
                ->orWhere('status', null)
                ->groupEnd()
                ->orderBy('username', 'ASC')
                ->findAll();

            // Garantizar que el técnico actualmente asignado aparezca en el selector aunque esté suspendido
            $assignedId = (int) $order['ot_usr'];
            $hasAssigned = false;
            foreach ($users as $u) {
                if ((int) $u->id === $assignedId) {
                    $hasAssigned = true;
                    break;
                }
            }
            if (!$hasAssigned && $assignedId > 0) {
                $assignedUser = $usersModel->findById($assignedId);
                if ($assignedUser) {
                    $users[] = $assignedUser;
                }
            }
            $data['users'] = $users;
        } else {
            $data['templates'] = $this->templateModel->where('plantilla_usr', $user->id)->findAll();
            $data['users'] = [];
        }

        echo view('template/header', ['title' => 'OT ' . $order['ot_numero']]);
        echo view('orders/edit', $data);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Actualizar orden
    // ---------------------------------------------------------------------
    public function update($id = null)
    {
        $user       = auth()->user();
        $canViewAll = $this->orderLifecycle->canViewAll($user);
        $lookup     = $this->orderLifecycle->findAuthorizedOrder($id !== null ? (int) $id : null, $user);

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Registro no encontrado');
        }

        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos');
        }

        $order = $lookup['order'];

        $rules = [
            'ot_numero' => [
                'rules'  => "required|is_unique[ordenes.ot_numero,ot_id,{$id}]|min_length[6]|max_length[10]",
                'errors' => [
                    'is_unique' => 'Ya existe otra orden de trabajo con este número. No puedes duplicarla.'
                ]
            ],
            'ot_tipo'      => 'required',
            'ot_cliente'   => 'required|min_length[5]',
            'ot_direccion' => 'required',
            'ot_contacto'  => 'permit_empty|numeric',
            'ot_txt'       => 'required',
            'ot_estado'    => 'required',
            'ot_precio'    => 'permit_empty|decimal',
        ];

        $postedTechnicianId = $this->request->getPost('ot_usr');
        if ($canViewAll && $postedTechnicianId !== null && $postedTechnicianId !== '') {
            $rules['ot_usr'] = [
                'rules'  => 'required|is_natural_no_zero|is_not_unique[users.id]',
                'errors' => [
                    'required'           => 'Debes seleccionar un técnico válido.',
                    'is_natural_no_zero' => 'El técnico seleccionado no es válido.',
                    'is_not_unique'      => 'El técnico seleccionado no existe en el sistema.',
                ],
            ];
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $imputada = $this->request->getPost('ot_imputada') == 1 ? 1 : 0;
        $precio = $this->request->getPost('ot_precio');

        $otFecha = OrderCatalog::parseDisplayDate($this->request->getPost('ot_fecha'));

        $data = [
            'ot_numero'        => $this->request->getPost('ot_numero'),
            'ot_tipo'          => $this->request->getPost('ot_tipo'),
            'ot_operadora'     => $this->request->getPost('ot_operadora'),
            'ot_cliente'       => $this->request->getPost('ot_cliente'),
            'ot_contacto'      => $this->request->getPost('ot_contacto'),
            'ot_direccion'     => $this->request->getPost('ot_direccion'),
            'ot_txt'           => $this->request->getPost('ot_txt'),
            'ot_estado'        => $this->request->getPost('ot_estado'),
            'ot_imputada'      => $imputada,
            'ot_fecha'         => $otFecha ?: $order['ot_fecha'],
            'ot_editado_usr'   => $user->id,
            'ot_editado_fecha' => date('Y-m-d'),
            'ot_precio'        => !empty($precio) ? floatval($precio) : 0.00,
        ];

        if ($canViewAll && $postedTechnicianId !== null && $postedTechnicianId !== '') {
            $data['ot_usr'] = (int) $postedTechnicianId;
        }

        if ($this->orderModel->update($id, $data)) {
            return redirect()->to('orders/edit/' . $id)->with('message', 'Orden actualizada correctamente');
        }

        return redirect()->back()->withInput()->with('error', 'Error al actualizar');
    }

    // ---------------------------------------------------------------------
    // Eliminar orden y sus evidencias en cascada
    // ---------------------------------------------------------------------
    public function delete($id = null)
    {
        $result = $this->orderLifecycle->deleteOrder($id !== null ? (int) $id : null, auth()->user());

        if ($result['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Registro no encontrado');
        }

        if ($result['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos');
        }

        if ($result['status'] === 'ok') {
            return redirect()->to('orders')->with('message', 'Registro eliminado');
        }

        return redirect()->to('orders')->with('error', 'Error al eliminar');
    }

    // ---------------------------------------------------------------------
    // Enviar detalles de la orden por correo
    // ---------------------------------------------------------------------
    public function sendEmail($id = null)
    {
        $lookup = $this->orderLifecycle->findAuthorizedOrder($id !== null ? (int) $id : null, auth()->user());

        if ($lookup['status'] === 'not_found') {
            return redirect()->to('orders')->with('error', 'Registro no encontrado');
        }

        if ($lookup['status'] === 'forbidden') {
            return redirect()->to('orders')->with('error', 'No tienes permisos para enviar esta orden por correo.');
        }

        $order = $lookup['order'];

        $emailRules = [
            'recipient_email' => [
                'rules' => 'required|valid_email',
                'errors' => [
                    'valid_email' => 'Por favor, introduce una dirección de correo válida.'
                ]
            ]
        ];

        if (!$this->validate($emailRules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $recipient   = (string) $this->request->getPost('recipient_email');
        $logoUrl     = base_url('assets/images/logos/email-logo.png');
        $messageBody = view('emails/order_details', [
            'order'   => $order,
            'logoUrl' => $logoUrl,
        ]);

        // Si la orden tiene partes de postes asociados, adjuntar automáticamente su PDF
        $attachments = [];
        $poleLifecycle = new \App\Libraries\PoleReportLifecycle();
        $poleReports   = $poleLifecycle->findByOrder((int) $order['ot_id'], auth()->user());

        if (!empty($poleReports)) {
            $prepared = array_map(static fn (array $rep): array => $poleLifecycle->prepareForRender($rep), $poleReports);
            $safeNum  = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $order['ot_numero']);
            $filename = count($prepared) === 1
                ? "Parte_Poste_{$safeNum}_P" . preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($poleReports[0]['pr_pole_number'] ?? '1')) . '.pdf'
                : "Partes_Postes_OT_{$safeNum}.pdf";

            $pdf    = (new \App\Libraries\PoleReportPdfRenderer())->renderBatch($prepared, $filename);
            $tmpDir = WRITEPATH . 'uploads';
            if (!is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }
            $pdfPath = $tmpDir . DIRECTORY_SEPARATOR . $pdf['filename'];
            file_put_contents($pdfPath, $pdf['bytes']);
            $attachments[] = $pdfPath;
        }

        $result = $this->smtpMailer->send(
            $recipient,
            'Detalles de la Orden de Trabajo ' . $order['ot_numero'],
            $messageBody,
            !empty($attachments) ? ['attachments' => $attachments] : []
        );

        foreach ($attachments as $tmpFile) {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }

        if ($result['ok']) {
            $msg = !empty($poleReports)
                ? "Correo enviado a {$recipient} con la orden y el PDF de partes de postes adjunto."
                : "El correo con los detalles de la orden ha sido enviado a {$recipient}.";
            return redirect()->back()->with('message', $msg);
        }

        log_message('error', 'Fallo al enviar correo de orden: ' . $result['debug']);
        return redirect()->back()->with('error', 'Fallo al enviar el correo. Por favor, revisa tus Ajustes SMTP.');
    }

    // ---------------------------------------------------------------------
    // Comprobar si el número de orden ya existe (AJAX)
    // ---------------------------------------------------------------------
    public function checkNumero()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acceso denegado']);
        }

        $numero = $this->request->getPost('ot_numero');
        $id = $this->request->getPost('ot_id'); // En caso de edición

        if (empty($numero)) {
            return $this->response->setJSON(['status' => 'ok']);
        }

        $query = $this->orderModel->where('ot_numero', $numero);
        if (!empty($id)) {
            $query->where('ot_id !=', $id);
        }

        $exists = $query->first();

        $csrfName = csrf_token();
        $csrfHash = csrf_hash();

        if ($exists) {
            $canView = auth()->user()->can('orders.view_all') || $exists['ot_usr'] == auth()->user()->id;
            return $this->response->setJSON([
                'status'    => 'error', 
                'message'   => 'El número de orden ya existe.',
                'order_id'  => $canView ? $exists['ot_id'] : null,
                'csrfToken' => $csrfHash
            ]);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'csrfToken' => $csrfHash
        ]);
    }

    // ---------------------------------------------------------------------
    // Panel de Facturación/Resumen Mensual
    // ---------------------------------------------------------------------
    public function billing()
    {
        $mes            = (string) ($this->request->getGet('mes') ?: date('m'));
        $year           = (string) ($this->request->getGet('year') ?: date('Y'));
        $selectedUserId = $this->request->getGet('user_id');
        $selectedId     = ($selectedUserId !== null && $selectedUserId !== '') ? (int) $selectedUserId : null;
        $actor          = auth()->user();

        $report = $this->monthlyBilling->buildReport($mes, $year, $actor, $selectedId);

        $users = [];
        if ($report['canViewAll']) {
            $usersModel = new UserModel();
            $users = $usersModel->groupStart()
                ->where('status !=', 'banned')
                ->orWhere('status', null)
                ->groupEnd()
                ->findAll();
        }

        $report['users'] = $users;

        echo view('template/header', ['title' => 'Facturación Mensual']);
        echo view('orders/billing', $report);
        echo view('template/footer');
    }

    // ---------------------------------------------------------------------
    // Descargar PDF de Facturación Mensual
    // ---------------------------------------------------------------------
    public function billingPdf()
    {
        $mes            = (string) ($this->request->getGet('mes') ?: date('m'));
        $year           = (string) ($this->request->getGet('year') ?: date('Y'));
        $selectedUserId = $this->request->getGet('user_id');
        $selectedId     = ($selectedUserId !== null && $selectedUserId !== '') ? (int) $selectedUserId : null;

        $report = $this->monthlyBilling->buildReport(
            $mes,
            $year,
            auth()->user(),
            $selectedId,
            $this->makeUserNameResolver()
        );

        $pdf = $this->monthlyBilling->renderPdf($report);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $pdf['filename'] . '"')
            ->setBody($pdf['bytes']);
    }

    // ---------------------------------------------------------------------
    // Enviar PDF de Facturación Mensual por Correo
    // ---------------------------------------------------------------------
    public function billingEmail()
    {
        $mes            = (string) ($this->request->getPost('mes') ?: date('m'));
        $year           = (string) ($this->request->getPost('year') ?: date('Y'));
        $emailDestino   = (string) $this->request->getPost('email_destino');
        $selectedUserId = $this->request->getPost('user_id');
        $selectedId     = ($selectedUserId !== null && $selectedUserId !== '') ? (int) $selectedUserId : null;

        if ($emailDestino === '' || !filter_var($emailDestino, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->with('error', 'Por favor, proporciona un correo destino válido.');
        }

        $report = $this->monthlyBilling->buildReport(
            $mes,
            $year,
            auth()->user(),
            $selectedId,
            $this->makeUserNameResolver()
        );

        $pdf      = $this->monthlyBilling->renderPdf($report);
        $filepath = WRITEPATH . 'uploads/' . $pdf['filename'];
        file_put_contents($filepath, $pdf['bytes']);

        $emailBody = view('emails/billing_report', [
            'nombreMes'     => $report['nombreMes'],
            'year'          => $report['year'],
            'tecnicoNombre' => $report['tecnicoNombre'],
            'orders'        => $report['orders'],
            'subtotal'      => $report['subtotal'],
            'iva'           => $report['iva'],
            'total'         => $report['total'],
            'logoUrl'       => base_url('assets/images/logos/email-logo.png'),
        ]);

        $result = $this->smtpMailer->send(
            $emailDestino,
            "Reporte de Facturación Mensual - {$report['nombreMes']} {$report['year']} ({$report['tecnicoNombre']})",
            $emailBody,
            ['attachments' => [$filepath]]
        );

        if (is_file($filepath)) {
            unlink($filepath);
        }

        if ($result['ok']) {
            return redirect()->to(base_url('orders/billing?mes=' . $mes . '&year=' . $year))
                ->with('message', 'El reporte mensual ha sido enviado exitosamente por correo a ' . $emailDestino);
        }

        log_message('error', 'Fallo al enviar reporte mensual: ' . $result['debug']);
        return redirect()->to(base_url('orders/billing?mes=' . $mes . '&year=' . $year))
            ->with('error', 'No se pudo enviar el reporte por correo. Por favor, verifica tus Ajustes SMTP en administración.');
    }

    // ---------------------------------------------------------------------
    // Helper privado para resolver el nombre de un técnico por ID
    // ---------------------------------------------------------------------
    private function makeUserNameResolver(): callable
    {
        $userProvider = auth()->getProvider();

        return static function (int $id) use ($userProvider): ?string {
            $u = $userProvider->findById($id);

            return $u ? (string) $u->username : null;
        };
    }
}
