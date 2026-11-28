<label>T&eacute;cnico
    <select name="tecnico_id" required>
        <?php $opciones = $tecnicosPorCentro[$row['centro_poblado_id']] ?? []; ?>
        <option value=""><?php echo $opciones ? 'Seleccionar' : 'Sin t&eacute;cnicos asignados'; ?></option>
        <?php foreach ($opciones as $opcion): ?>
            <option value="<?php echo e($opcion['id']); ?>" <?php echo (int) ($row['tecnico_asignado'] ?? 0) === (int) $opcion['id'] ? 'selected' : ''; ?>><?php echo e($opcion['nombre']); ?></option>
        <?php endforeach; ?>
    </select>
</label>
