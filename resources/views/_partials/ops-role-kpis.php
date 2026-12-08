<?php
/**
 * KPI role-specific untuk dashboard baca-saja.
 * $kpiItems diisi oleh view Staff/Admin dari OperationsDashboard::overview().
 * @var array<int,array{label:string,value:string,description:string,priority?:bool,money?:bool}> $kpiItems
 */
?>
<div class="ops-kpi-grid ops-workspace-kpis">
  <?php foreach ($kpiItems as $metric): ?>
    <div class="ops-kpi<?= !empty($metric['priority']) ? ' ops-kpi--priority' : '' ?>">
      <p><?= e($metric['label']) ?></p>
      <strong<?= !empty($metric['money']) ? ' class="ops-money"' : '' ?>><?= e($metric['value']) ?></strong>
      <span><?= e($metric['description']) ?></span>
    </div>
  <?php endforeach; ?>
</div>
