<?php
// Helper para generar un PDF mínimo y HTML de recibo.
// Extraído y simplificado a partir de recibo.php

function pdf_escape_text($s) {
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
    if ($converted === false) { $converted = utf8_decode((string)$s); }
    $converted = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    return $converted;
}

function generar_pdf_recibo($cliente, $productos, $total) {
    // Definir colores
    $brand_color = "0.00 0.60 0.65"; // #009AA7
    $text_color = "0.17 0.24 0.31";  // #2C3E50
    $gray = "0.80 0.80 0.80";        // #CCCCCC
    
    // Inicializar array de líneas
    $lines = [];
    
    // Logo y encabezado
    $lines[] = "BT";
    $lines[] = "/F2 24 Tf";
    $lines[] = "$brand_color rg";
    $lines[] = "1 0 0 1 50 800 Tm";
    $lines[] = "(SportX) Tj";
    
    // Título y fecha
    $lines[] = "/F1 12 Tf";
    $lines[] = "$text_color rg";
    $lines[] = "1 0 0 1 50 770 Tm";
    $lines[] = "(RECIBO DE COMPRA) Tj";
    $lines[] = "1 0 0 1 50 750 Tm";
    $lines[] = "(Fecha: " . date('d/m/Y H:i') . ") Tj";
    
    // Cliente
    if ($cliente) {
        $lines[] = "1 0 0 1 50 730 Tm";
        $lines[] = "(Cliente: " . pdf_escape_text($cliente) . ") Tj";
        $y_start = 690;
    } else {
        $y_start = 710;
    }
    $lines[] = "ET";
    
    // Línea separadora encabezados
    $lines[] = "$gray RG";
    $lines[] = "50 $y_start m 545 $y_start l S";
    
    // Encabezados de tabla
    $lines[] = "BT";
    $lines[] = "/F2 10 Tf";
    $lines[] = "$text_color rg";
    $lines[] = "1 0 0 1 50 " . ($y_start - 20) . " Tm";
    $lines[] = "(Producto) Tj";
    $lines[] = "1 0 0 1 350 " . ($y_start - 20) . " Tm";
    $lines[] = "(Cant.) Tj";
    $lines[] = "1 0 0 1 400 " . ($y_start - 20) . " Tm";
    $lines[] = "(Precio) Tj";
    $lines[] = "1 0 0 1 470 " . ($y_start - 20) . " Tm";
    $lines[] = "(Subtotal) Tj";
    $lines[] = "ET";
    
    // Línea separadora después de encabezados
    $lines[] = "$gray RG";
    $lines[] = "50 " . ($y_start - 30) . " m 545 " . ($y_start - 30) . " l S";
    
    // Productos
    $y = $y_start - 50;
    foreach ($productos as $p) {
        $nombre = mb_substr($p['nombre'] ?? '', 0, 35, 'UTF-8');
        $cant = (int)($p['cantidad'] ?? 0);
        $precio = number_format((float)($p['precio'] ?? 0), 2);
        $sub = number_format((float)($p['subtotal'] ?? 0), 2);
        
        $lines[] = "BT";
        $lines[] = "/F1 10 Tf";
        $lines[] = "$text_color rg";
        $lines[] = "1 0 0 1 50 $y Tm";
        $lines[] = "(" . pdf_escape_text($nombre) . ") Tj";
        $lines[] = "1 0 0 1 350 $y Tm";
        $lines[] = "(" . $cant . ") Tj";
        $lines[] = "1 0 0 1 400 $y Tm";
        $lines[] = "($" . $precio . ") Tj";
        $lines[] = "1 0 0 1 470 $y Tm";
        $lines[] = "($" . $sub . ") Tj";
        $lines[] = "ET";
        $y -= 20;
    }
    
    // Línea separadora antes del total
    $lines[] = "$gray RG";
    $lines[] = "50 " . ($y + 10) . " m 545 " . ($y + 10) . " l S";
    
    // Total
    $lines[] = "BT";
    $lines[] = "/F2 12 Tf";
    $lines[] = "$brand_color rg";
    $lines[] = "1 0 0 1 400 " . ($y - 10) . " Tm";
    $lines[] = "(TOTAL:) Tj";
    $lines[] = "1 0 0 1 470 " . ($y - 10) . " Tm";
    $lines[] = "($" . number_format($total, 2) . ") Tj";
    $lines[] = "ET";
    
    // Pie de página
    $lines[] = "BT";
    $lines[] = "/F1 10 Tf";
    $lines[] = "$text_color rg";
    $lines[] = "1 0 0 1 50 50 Tm";
    $lines[] = "(¡Gracias por su compra!) Tj";
    $lines[] = "ET";
    
    // Unir el contenido con saltos de línea Unix
    $content = implode("\n", array_filter($lines));
    
    // Objetos del PDF
    $obj5 = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
    $obj6 = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";
    
    // Asegurar que el contenido tenga los saltos de línea correctos
    $content = str_replace(["\r\n", "\r"], "\n", $content);
    $len = strlen($content);
    $obj4 = "4 0 obj\n<< /Length $len >>\nstream\n" . $content . "\nendstream\nendobj\n";
    
    // Página con recursos de fuentes
    $obj3 = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R " .
            "/Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>\nendobj\n";
    $obj2 = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $obj1 = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $add = function($obj) use (&$pdf, &$offsets) { 
        $offsets[] = strlen($pdf); 
        $pdf .= $obj; 
    };
    
    $add($obj1); 
    $add($obj2); 
    $add($obj3); 
    $add($obj4); 
    $add($obj5);
    $add($obj6);
    
    $xref_pos = strlen($pdf);
    $count = count($offsets);
    
    $pdf .= "xref\n0 " . ($count + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 0; $i < $count; $i++) { 
        $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n"; 
    }
    
    $pdf .= "trailer\n<< /Size " . ($count + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref_pos . "\n%%EOF";
    
    return $pdf;
}

function generar_html_recibo($cliente, $productos, $total) {
    $html = '<div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;">';
    
    // Encabezado con estilo
    $html .= '<div style="text-align: center; margin-bottom: 30px;">';
    $html .= '<h1 style="color: #009AA7; font-size: 32px; margin: 0;">SportX</h1>';
    $html .= '<h2 style="color: #2C3E50; margin: 10px 0;">Recibo de Compra</h2>';
    $html .= '</div>';
    
    // Información del recibo
    $html .= '<div style="margin-bottom: 30px; color: #2C3E50;">';
    $html .= '<p><strong>Fecha:</strong> ' . date('d/m/Y H:i') . '</p>';
    if ($cliente) {
        $html .= '<p><strong>Cliente:</strong> ' . htmlspecialchars($cliente) . '</p>';
    }
    $html .= '</div>';
    
    // Tabla de productos
    $html .= '<table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">';
    $html .= '<thead>';
    $html .= '<tr style="background-color: #009AA7; color: white;">';
    $html .= '<th style="padding: 12px; text-align: left;">Producto</th>';
    $html .= '<th style="padding: 12px; text-align: center;">Cantidad</th>';
    $html .= '<th style="padding: 12px; text-align: right;">Precio</th>';
    $html .= '<th style="padding: 12px; text-align: right;">Subtotal</th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';
    
    foreach ($productos as $p) {
        $html .= '<tr style="border-bottom: 1px solid #eee;">';
        $html .= '<td style="padding: 12px;">' . htmlspecialchars($p['nombre']) . '</td>';
        $html .= '<td style="padding: 12px; text-align: center;">' . (int)$p['cantidad'] . '</td>';
        $html .= '<td style="padding: 12px; text-align: right;">$' . number_format((float)$p['precio'], 2) . '</td>';
        $html .= '<td style="padding: 12px; text-align: right;">$' . number_format((float)$p['subtotal'], 2) . '</td>';
        $html .= '</tr>';
    }
    
    // Total
    $html .= '<tr>';
    $html .= '<td colspan="3" style="padding: 12px; text-align: right; font-weight: bold;">TOTAL</td>';
    $html .= '<td style="padding: 12px; text-align: right; font-weight: bold; color: #009AA7;">$' . number_format((float)$total, 2) . '</td>';
    $html .= '</tr>';
    $html .= '</tbody>';
    $html .= '</table>';
    
    // Footer
    $html .= '<div style="text-align: center; color: #2C3E50; margin-top: 30px;">';
    $html .= '<p style="font-size: 18px;">¡Gracias por su compra!</p>';
    $html .= '</div>';
    
    $html .= '</div>';
    return $html;
}

/**
 * Intenta decrementar stock para una lista de productos en una única transacción.
 * $productos es un array de items con keys: id_producto, cantidad
 * Devuelve true si se aplicó correctamente, false en caso contrario y llena $error con mensaje.
 */
function deduct_stock_transaction(mysqli $conn, array $productos, string &$error): bool {
    $error = '';
    if (empty($productos)) return true;
    try {
        $conn->begin_transaction();
        foreach ($productos as $p) {
            $id = (int)($p['id_producto'] ?? $p['id'] ?? 0);
            $qty = (int)($p['cantidad'] ?? $p['cantidad'] ?? 0);
            if ($id <= 0 || $qty <= 0) continue;
            // Actualizar stock solo si hay suficiente
            $stmt = $conn->prepare('UPDATE producto SET stock = stock - ? WHERE id_producto = ? AND (stock IS NULL OR stock >= ?)');
            if (!$stmt) {
                $error = 'Error preparando la actualización de stock: ' . $conn->error;
                $conn->rollback();
                return false;
            }
            $stmt->bind_param('iii', $qty, $id, $qty);
            $stmt->execute();
            if ($stmt->affected_rows <= 0) {
                $stmt->close();
                $conn->rollback();
                $error = 'Stock insuficiente para el producto ID ' . $id;
                return false;
            }
            $stmt->close();
        }
        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        $error = 'Excepción al decrementar stock: ' . $e->getMessage();
        return false;
    }
}

?>
