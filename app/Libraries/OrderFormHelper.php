<?php

namespace App\Libraries;

class OrderFormHelper
{
    // ---------------------------------------------------------------------
    // Reglas de validación centralizadas para creación y edición de OTs
    // ---------------------------------------------------------------------
    public static function validationRules(?int $ignoreOrderId = null, bool $validateTechnician = false): array
    {
        $isUpdate = $ignoreOrderId !== null;

        $rules = [
            'ot_numero' => [
                'rules'  => $isUpdate
                    ? "required|is_unique[ordenes.ot_numero,ot_id,{$ignoreOrderId}]|min_length[6]|max_length[10]"
                    : 'required|is_unique[ordenes.ot_numero]|min_length[6]|max_length[10]',
                'errors' => [
                    'is_unique' => $isUpdate
                        ? 'Ya existe otra orden de trabajo con este número. No puedes duplicarla.'
                        : 'Ya existe una orden de trabajo con este número. No puedes duplicarla.',
                ],
            ],
            'ot_tipo'      => 'required',
            'ot_cliente'   => 'required|min_length[5]',
            'ot_direccion' => 'required',
            'ot_contacto'  => 'permit_empty|numeric',
            'ot_txt'       => 'required',
            'ot_estado'    => 'required',
            'ot_precio'    => 'permit_empty|decimal',
        ];

        if (! $isUpdate) {
            $rules['ot_operadora'] = 'required';
        }

        if ($validateTechnician) {
            $rules['ot_usr'] = [
                'rules'  => 'required|is_natural_no_zero|is_not_unique[users.id]',
                'errors' => [
                    'required'           => 'Debes seleccionar un técnico válido.',
                    'is_natural_no_zero' => 'El técnico seleccionado no es válido.',
                    'is_not_unique'      => 'El técnico seleccionado no existe en el sistema.',
                ],
            ];
        }

        return $rules;
    }

    // ---------------------------------------------------------------------
    // Construir payload normalizado para insertar o actualizar una OT
    // ---------------------------------------------------------------------
    public static function buildPayload(
        array $post,
        int $actorId,
        ?array $existingOrder = null,
        bool $allowTechnicianReassign = false
    ): array {
        $imputada    = ($post['ot_imputada'] ?? null) == 1 ? 1 : 0;
        $precio      = $post['ot_precio'] ?? null;
        $parsedFecha = OrderCatalog::parseDisplayDate($post['ot_fecha'] ?? null);

        $data = [
            'ot_numero'    => $post['ot_numero'] ?? null,
            'ot_tipo'      => $post['ot_tipo'] ?? null,
            'ot_operadora' => $post['ot_operadora'] ?? null,
            'ot_cliente'   => $post['ot_cliente'] ?? null,
            'ot_contacto'  => $post['ot_contacto'] ?? null,
            'ot_direccion' => $post['ot_direccion'] ?? null,
            'ot_txt'       => $post['ot_txt'] ?? null,
            'ot_estado'    => $post['ot_estado'] ?? null,
            'ot_imputada'  => $imputada,
            'ot_precio'    => ! empty($precio) ? (float) $precio : 0.00,
        ];

        if ($existingOrder === null) {
            $data['ot_fecha'] = $parsedFecha ?: date('Y-m-d');
            $data['ot_usr']   = $actorId;
        } else {
            $data['ot_fecha']         = $parsedFecha ?: ($existingOrder['ot_fecha'] ?? date('Y-m-d'));
            $data['ot_editado_usr']   = $actorId;
            $data['ot_editado_fecha'] = date('Y-m-d');

            $postedTech = $post['ot_usr'] ?? null;
            if ($allowTechnicianReassign && $postedTech !== null && $postedTech !== '') {
                $data['ot_usr'] = (int) $postedTech;
            }
        }

        return $data;
    }
}
