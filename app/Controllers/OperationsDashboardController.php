<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Middleware\Guards;
use App\Models\OperationsDashboard;
use Throwable;

/** Hanya baca data operasional; belum memproses transaksi. */
final class OperationsDashboardController
{
    public function staff(): void
    {
        $user = Guards::requireRole('staff', 'admin');
        $this->show('staff', $user);
    }

    public function admin(): void
    {
        $user = Guards::requireRole('admin');
        $this->show('admin', $user);
    }

    /** @param array<string,mixed> $user */
    private function show(string $role, array $user): void
    {
        $dashboard = null;
        $dashboardError = false;
        try {
            $period = query('periode');
            $dashboard = (new OperationsDashboard())->overview($role === 'admin' && isset(OperationsDashboard::PERIODS[$period]) ? $period : '7h');
        } catch (Throwable $e) {
            error_log('Operations dashboard unavailable: ' . $e::class . ': ' . $e->getMessage());
            $dashboardError = true;
        }
        View::render($role, [
            'page' => $role,
            'title' => 'Dashboard ' . ucfirst($role),
            'user' => $user,
            'dashboard' => $dashboard,
            'dashboardError' => $dashboardError,
        ], $dashboardError ? 503 : 200, $role);
    }
}
