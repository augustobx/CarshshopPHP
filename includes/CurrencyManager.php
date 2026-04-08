<?php
/**
 * CurrencyManager - Gestor centralizado de monedas
 * 
 * REGLA DE NEGOCIO:
 * - ARS es la moneda transaccional principal
 * - USD es solo para visualización (conversión dinámica)
 * - Todos los cálculos y guardados se hacen en ARS
 * - Se guarda la cotización usada en cada transacción para auditoría
 */

class CurrencyManager {
    private $conn;
    private $cotizacion = null;
    private $source = null;
    private $field = null;

    /**
     * Constructor
     * @param mysqli $conn Conexión a la base de datos
     */
    public function __construct($conn) {
        $this->conn = $conn;
    }

    /**
     * Obtiene la cotización activa del sistema (con cache)
     * Prioridad: dolar_{source}_{field} > dolar_{source} > dolar > dolar_blue
     * 
     * @return float Cotización actual
     */
    public function getCotizacion() {
        if ($this->cotizacion !== null) {
            return $this->cotizacion;
        }

        // Obtener preferencias configuradas
        $this->source = strtolower((string)$this->getConfig('dolar_source', 'blue'));
        $this->field = strtolower((string)$this->getConfig('dolar_field', 'venta'));

        // Orden de prioridad para buscar la cotización
        $keys = [
            "dolar_{$this->source}_{$this->field}",
            "dolar_{$this->source}",
            "dolar",
            "dolar_blue"
        ];

        foreach ($keys as $key) {
            $value = $this->getConfig($key);
            if ($value !== null && $value !== '' && is_numeric($value)) {
                $this->cotizacion = (float)$value;
                return $this->cotizacion;
            }
        }

        // Fallback a 0 si no se encuentra ninguna cotización
        $this->cotizacion = 0.0;
        return $this->cotizacion;
    }

    /**
     * Convierte USD a ARS (moneda principal)
     * 
     * @param float $usd Monto en USD
     * @return float Monto en ARS
     */
    public function usdToArs($usd) {
        $usd = (float)$usd;
        $cotiz = $this->getCotizacion();
        
        if ($cotiz <= 0) {
            return 0.0;
        }
        
        return round($usd * $cotiz, 2);
    }

    /**
     * Convierte ARS a USD (para display)
     * 
     * @param float $ars Monto en ARS
     * @return float Monto en USD
     */
    public function arsToUsd($ars) {
        $ars = (float)$ars;
        $cotiz = $this->getCotizacion();
        
        if ($cotiz <= 0) {
            return 0.0;
        }
        
        return round($ars / $cotiz, 2);
    }

    /**
     * Normaliza entrada de moneda: siempre devuelve ARS como principal
     * 
     * REGLA: Si viene ARS, ARS tiene prioridad. Si no, convertir USD a ARS.
     * 
     * @param float|string $ars_input Monto ingresado en ARS
     * @param float|string $usd_input Monto ingresado en USD
     * @return array ['ars' => float, 'usd' => float, 'cotizacion' => float]
     */
    public function normalizeInput($ars_input, $usd_input) {
        $ars = $this->parseNumber($ars_input);
        $usd = $this->parseNumber($usd_input);
        $cotiz = $this->getCotizacion();

        // Prioridad 1: Si viene ARS (> 0), usarlo como base
        if ($ars > 0) {
            return [
                'ars' => $ars,
                'usd' => $this->arsToUsd($ars),
                'cotizacion' => $cotiz
            ];
        }

        // Prioridad 2: Si viene USD, convertir a ARS
        if ($usd > 0) {
            return [
                'ars' => $this->usdToArs($usd),
                'usd' => $usd,
                'cotizacion' => $cotiz
            ];
        }

        // Ninguno informado: devolver ceros
        return [
            'ars' => 0.0,
            'usd' => 0.0,
            'cotizacion' => $cotiz
        ];
    }

    /**
     * Normaliza par de precios (compra/venta) manteniendo ambos valores
     * Útil cuando ambos campos ya existen en BD
     * 
     * @param float $usd Precio en USD (de BD)
     * @param float $ars Precio en ARS (de BD)
     * @return array ['usd' => float, 'ars' => float]
     */
    public function normalizePair($usd, $ars) {
        $usd = is_numeric($usd) ? (float)$usd : 0.0;
        $ars = is_numeric($ars) ? (float)$ars : 0.0;
        $cotiz = $this->getCotizacion();

        // Si falta ARS pero hay USD, calcular ARS
        if ($ars <= 0 && $usd > 0 && $cotiz > 0) {
            $ars = $this->usdToArs($usd);
        }

        // Si falta USD pero hay ARS, calcular USD
        if ($usd <= 0 && $ars > 0 && $cotiz > 0) {
            $usd = $this->arsToUsd($ars);
        }

        return ['usd' => $usd, 'ars' => $ars];
    }

    /**
     * Parsea un número con formato flexible
     * Acepta: "1.234.567,89" (formato AR) o "1,234,567.89" (formato US)
     * 
     * @param mixed $value Valor a parsear
     * @return float Número parseado
     */
    public function parseNumber($value) {
        if (is_numeric($value)) {
            return (float)$value;
        }

        $value = trim((string)$value);
        if ($value === '') {
            return 0.0;
        }

        // Remover espacios no-breaking y normales
        $value = str_replace(["\xC2\xA0", " "], '', $value);
        
        // Remover puntos de miles (ej: 1.234.567 -> 1234567)
        $value = preg_replace('/\.(?=\d{3}(\D|$))/', '', $value);
        
        // Convertir coma a punto decimal
        $value = str_replace(',', '.', $value);
        
        return is_numeric($value) ? (float)$value : 0.0;
    }

    /**
     * Formatea un monto en ARS para display
     * 
     * @param float $ars Monto en ARS
     * @return string Formato: "$ 1.234.567,89"
     */
    public function formatARS($ars) {
        return '$ ' . number_format((float)$ars, 2, ',', '.');
    }

    /**
     * Formatea un monto en USD para display
     * 
     * @param float $usd Monto en USD
     * @return string Formato: "U$S 12.345,67"
     */
    public function formatUSD($usd) {
        return 'U$S ' . number_format((float)$usd, 2, ',', '.');
    }

    /**
     * Obtiene un valor de configuración
     * 
     * @param string $key Clave de configuración
     * @param mixed $default Valor por defecto si no existe
     * @return mixed Valor de configuración
     */
    private function getConfig($key, $default = null) {
        $sql = "SELECT valor FROM configuracion WHERE clave = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return $row ? $row['valor'] : $default;
    }

    /**
     * Obtiene información completa de la cotización actual
     * 
     * @return array ['value' => float, 'source' => string, 'field' => string]
     */
    public function getCotizacionInfo() {
        $cotiz = $this->getCotizacion();
        return [
            'value' => $cotiz,
            'source' => $this->source ?? 'blue',
            'field' => $this->field ?? 'venta',
            'formatted' => number_format($cotiz, 2, ',', '.')
        ];
    }
}
