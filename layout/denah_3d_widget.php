<?php

declare(strict_types=1);

$d3_room_name = $d3_room_name ?? 'Kamar';
$d3_jenis = $d3_jenis ?? 'Non-AC';
$d3_tarif_label = $d3_tarif_label ?? '';
$d3_status_label = $d3_status_label ?? 'Kosong';
$d3_height = isset($d3_height) ? (int) $d3_height : 0;
?>
<div class="denah-3d-wrap"
     data-denah-3d
     data-room="<?= e($d3_room_name) ?>"
     data-jenis="<?= e($d3_jenis) ?>"
     data-height="<?= $d3_height ?>">
  <div class="denah-room-hud-bar">
    <span class="denah-hud-title"><?= e($d3_room_name) ?></span>
    <span class="denah-hud-meta">
      <?= e($d3_jenis) ?> · <?= e($d3_tarif_label) ?> · <?= e($d3_status_label) ?>
    </span>
  </div>
  <div class="denah-3d-shell"<?= $d3_height > 0 ? ' style="height: ' . $d3_height . 'px;"' : '' ?>>
    <div class="denah-3d-canvas-host"></div>
    <div class="denah-label-layer"></div>

    <div class="denah-webgl-fallback" style="display: none;">
      <div class="denah-fallback-box"></div>
    </div>

    <div class="denah-controls">
      <button type="button" class="denah-btn is-active" data-3d-action="iso">Sudut 3D</button>
      <button type="button" class="denah-btn" data-3d-action="top">Tampak Atas</button>
      <button type="button" class="denah-btn" data-3d-action="wall">Dinding: Solid</button>
      <button type="button" class="denah-btn" data-3d-action="label">Label: OFF</button>
    </div>
  </div>
</div>