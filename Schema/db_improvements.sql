-- =====================================================
-- Script de Mejoras de BD - Auditoría CarsShop
-- Fecha: 2026-02-23
-- =====================================================

-- 1. AGREGAR "Señado" al ENUM de estado en vehiculos
-- IMPORTANTE: Ejecutar PRIMERO este paso
ALTER TABLE vehiculos MODIFY COLUMN estado ENUM('En Preparación','Listo para Venta','En Consignación','Señado','Vendido') NOT NULL DEFAULT 'En Preparación';

-- 2. Corregir vehículos con estado vacío
UPDATE vehiculos SET estado = 'En Preparación' WHERE estado = '' OR estado IS NULL;

-- 3. Corregir ventas con estado_venta vacío
UPDATE ventas SET estado_venta = 'En Proceso' WHERE estado_venta = '' OR estado_venta IS NULL;

-- 4. Eliminar índice duplicado en vehiculo_precios_historial
-- (tiene 'id_vehiculo' y 'idx_vph_veh' sobre la misma columna)
ALTER TABLE vehiculo_precios_historial DROP INDEX id_vehiculo;

-- 5. Agregar campo fecha_finalizacion a tareas
ALTER TABLE tareas ADD COLUMN fecha_finalizacion DATETIME DEFAULT NULL AFTER estado_tarea;

-- 6. Eliminar tabla de backup de producción (exportar antes si se necesita)
-- NOTA: Ejecutar solo si ya se tiene un dump externo del backup
-- DROP TABLE IF EXISTS ventas_backup_20251125;

-- 7. Eliminar tabla de log de migración (ya no se necesita)
-- DROP TABLE IF EXISTS migration_log;

-- 8. Verificar resultados
SELECT 'Vehículos con estado vacío:' AS check_name, COUNT(*) AS count FROM vehiculos WHERE estado = '' OR estado IS NULL
UNION ALL
SELECT 'Ventas con estado vacío:', COUNT(*) FROM ventas WHERE estado_venta = '' OR estado_venta IS NULL;

-- 9. Verificar ENUM actualizado
SHOW COLUMNS FROM vehiculos LIKE 'estado';
