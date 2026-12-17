<?php

namespace App\Controllers;

use App\Libraries\ImageOptimizer;
use App\Libraries\OrderLifecycle;

class ImageController extends BaseController
{
    protected OrderLifecycle $orderLifecycle;
    protected ImageOptimizer $imageOptimizer;

    public function __construct()
    {
        $this->orderLifecycle = new OrderLifecycle();
        $this->imageOptimizer = new ImageOptimizer();
    }

    // ---------------------------------------------------------------------
    // Subir imagen para una orden
    // ---------------------------------------------------------------------
    public function store()
    {
        $orderId = $this->request->getPost('ot_id');
        $lookup  = $this->orderLifecycle->findAuthorizedOrder($orderId !== null ? (int) $orderId : null, auth()->user());

        if ($lookup['status'] === 'not_found') {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Orden no encontrada']);
            }
            return redirect()->back()->with('error', 'Orden no encontrada');
        }

        if ($lookup['status'] === 'forbidden') {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Sin permisos']);
            }
            return redirect()->back()->with('error', 'Sin permisos para subir adjuntos a esta orden');
        }

        $validationRules = [
            'imagen' => [
                'label' => 'Imagen de orden',
                'rules' => [
                    'uploaded[imagen]',
                    'is_image[imagen]',
                    'mime_in[imagen,image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                    'max_size[imagen,10240]',
                ],
                'errors' => [
                    'uploaded' => 'Debes seleccionar un archivo de imagen.',
                    'is_image' => 'El archivo seleccionado no es una imagen válida.',
                    'mime_in'  => 'Formato no permitido. Solo se aceptan imágenes JPG, PNG, GIF o WebP.',
                    'max_size' => 'El tamaño de la imagen no puede superar los 10MB.',
                ],
            ],
        ];

        if (!$this->validate($validationRules)) {
            $errorMsg = implode(' ', $this->validator->getErrors());
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(400)->setJSON(['error' => $errorMsg]);
            }
            return redirect()->back()->with('error', $errorMsg);
        }

        $file = $this->request->getFile('imagen');

        if ($file && $file->isValid() && !$file->hasMoved()) {
            $newName    = $file->getRandomName();
            $uploadsDir = $this->orderLifecycle->getUploadsDir();
            $file->move($uploadsDir, $newName);

            // Redimensionar (máx. 1920 px) y comprimir (~80%) automáticamente
            $fullPath = rtrim($uploadsDir, '/\\') . DIRECTORY_SEPARATOR . $newName;
            $this->imageOptimizer->optimize($fullPath);

            $this->orderLifecycle->registerEvidence((int) $orderId, $newName);

            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'success', 'filename' => $newName]);
            }
            return redirect()->back()->with('message', 'Imagen subida correctamente');
        }

        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Error al subir la imagen']);
        }
        return redirect()->back()->with('error', 'Error al subir la imagen');
    }

    // ---------------------------------------------------------------------
    // Eliminar imagen
    // ---------------------------------------------------------------------
    public function delete($id = null)
    {
        $result = $this->orderLifecycle->deleteEvidence($id !== null ? (int) $id : null, auth()->user());

        if ($result['status'] === 'not_found') {
            return redirect()->back()->with('error', 'Imagen no encontrada');
        }

        if ($result['status'] === 'forbidden') {
            return redirect()->back()->with('error', 'Sin permisos para eliminar esta imagen');
        }

        if ($result['status'] === 'ok') {
            return redirect()->back()->with('message', 'Imagen eliminada correctamente');
        }

        return redirect()->back()->with('error', 'No se pudo eliminar el registro de la imagen');
    }
}
