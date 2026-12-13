<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Models\Audit;
use Carbon\Carbon;

class RptAuditoriasControlador extends ReporteControlador
{
    private function getQuery()
    {
        $query = Audit::join('users', 'users.id', '=', 'audits.user_id')
            ->select([
                'audits.id as ID',
                'audits.created_at as CREATED_AT',
                'users.username as USER',
                'audits.event as EVENT',
                // 'audits.auditable_id as AUDITABLE_ID',
                \DB::raw('REPLACE(audits.auditable_type, \'App\\Models\\\', \'\') as "MODULE"'),
                'audits.old_values as OLD_VALUES',
                'audits.new_values as NEW_VALUES',
                'audits.url as URL',
                'audits.ip_address as IP_ADDRESS',
                'audits.user_agent as USER_AGENT',
                'audits.updated_at as UPDATED_AT',
            ])->orderBy('audits.id', 'desc');

        return $query;
    }

    /**
     * @return Json
     */
    public function logsAuditorias($columnChart, $columnType)
    {
        $query = $this->getQuery();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('audits.created_at', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('audits.created_at', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['user'])) {
            $query->where('audits.username', 'like', $this->data['user']);
        }
        if (isset($this->data['event'])) {
            $query->where('audits.event', 'like', $this->data['event']);
        }
        if (isset($this->data['module'])) {
            $query->where('audits.auditable_type', '=', 'App\\Models\\'.$this->data['module']);
        }

        return $this->buildJson($query, $columnChart);
    }
}
