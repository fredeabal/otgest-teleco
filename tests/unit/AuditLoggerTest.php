<?php

namespace Tests\Unit;

use App\Libraries\AuditLogger;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

final class AuditLoggerTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = null;

    public function testRecordPersistsAuditLogWithActorContextAndIp(): void
    {
        $logger = new AuditLogger($this->db);
        $actor  = (object) [
            'id'       => 42,
            'username' => 'tecnico42',
            'name'     => 'Carlos Técnico',
        ];

        $saved = $logger->record(
            'orders',
            'created',
            'Creó la orden OT-999',
            'order',
            999,
            ['numero' => 'OT-999', 'tipo' => 'Instalación'],
            $actor,
            '192.168.1.50'
        );

        $this->assertTrue($saved);

        $row = $this->db->table('audit_logs')->where('entity_id', 999)->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertSame(42, (int) $row['user_id']);
        $this->assertSame('Carlos Técnico', $row['username']);
        $this->assertSame('orders', $row['module']);
        $this->assertSame('created', $row['action']);
        $this->assertSame('order', $row['entity_type']);
        $this->assertSame('Creó la orden OT-999', $row['summary']);
        $this->assertSame('192.168.1.50', $row['ip_address']);
        $this->assertSame('OT-999', json_decode((string) $row['context_json'], true)['numero']);
    }

    public function testPurgeOlderThanDeletesOnlyExpiredEntries(): void
    {
        $this->db->table('audit_logs')->insert([
            'user_id'    => 1,
            'username'   => 'Admin',
            'module'     => 'orders',
            'action'     => 'deleted',
            'summary'    => 'Registro antiguo',
            'created_at' => date('Y-m-d H:i:s', strtotime('-120 days')),
        ]);

        $this->db->table('audit_logs')->insert([
            'user_id'    => 1,
            'username'   => 'Admin',
            'module'     => 'orders',
            'action'     => 'created',
            'summary'    => 'Registro reciente',
            'created_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
        ]);

        $logger  = new AuditLogger($this->db);
        $deleted = $logger->purgeOlderThan(90);

        $this->assertSame(1, $deleted);
        $remaining = $this->db->table('audit_logs')->get()->getResultArray();
        $this->assertCount(1, $remaining);
        $this->assertSame('Registro reciente', $remaining[0]['summary']);
    }

    public function testLabelsAndBadgesFallbackGracefully(): void
    {
        $this->assertSame('Órdenes', AuditLogger::moduleLabel('orders'));
        $this->assertSame('Custom', AuditLogger::moduleLabel('custom'));
        $this->assertSame('Eliminación', AuditLogger::actionLabel('deleted'));
        $this->assertStringContainsString('text-danger', AuditLogger::actionBadgeClass('deleted'));
        $this->assertStringContainsString('text-secondary', AuditLogger::actionBadgeClass('unknown_action'));
    }
}
