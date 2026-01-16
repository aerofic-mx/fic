<?php
// src/Servicios/PdfService.php
require_once __DIR__ . '/../Libs/fpdf/fpdf.php';

class PdfService extends FPDF {
    
    function Header() {
        // Logo simulado (Texto)
        $this->SetFont('Arial', 'B', 24);
        $this->SetTextColor(15, 23, 42); // Midnight Blue
        $this->Cell(0, 10, 'AeroFic', 0, 1, 'L');
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(100);
        $this->Cell(0, 5, 'Boarding Pass / Pase de Abordar', 0, 1, 'L');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    /**
     * Dibuja un ticket individual en el PDF
     */
    public function addTicket($vuelo, $pasajero, $asiento, $clase) {
        $this->AddPage('P', [210, 100]); // Formato apaisado pequeño (tipo ticket)
        
        // Marco Azul
        $this->SetFillColor(14, 165, 233); // Electric Cyan
        $this->Rect(0, 0, 15, 100, 'F');
        
        // Datos Vuelo
        $this->SetXY(20, 10);
        $this->SetFont('Arial', 'B', 30);
        $this->SetTextColor(15, 23, 42);
        $this->Cell(40, 15, $vuelo['origen_iata'], 0, 0);
        $this->SetFont('Arial', '', 14);
        $this->SetTextColor(150);
        $this->Cell(10, 15, '>', 0, 0, 'C');
        $this->SetFont('Arial', 'B', 30);
        $this->SetTextColor(15, 23, 42);
        $this->Cell(40, 15, $vuelo['destino_iata'], 0, 1);

        // Detalles
        $y = 35;
        $this->drawLabelValue(20, $y, 'PASSENGER', $pasajero);
        $this->drawLabelValue(90, $y, 'FLIGHT', $vuelo['numero_vuelo']);
        $this->drawLabelValue(130, $y, 'DATE', date('d M Y', strtotime($vuelo['hora_salida'])));
        
        $y += 20;
        $this->drawLabelValue(20, $y, 'SEAT', $asiento, true); // Asiento Grande
        $this->drawLabelValue(90, $y, 'CLASS', ucfirst($clase));
        $this->drawLabelValue(130, $y, 'BOARDING', date('H:i', strtotime($vuelo['hora_salida']) - 3600));

        // Código de barras simulado
        $this->SetFillColor(0);
        $this->Rect(170, 10, 10, 80, 'F');
    }

    private function drawLabelValue($x, $y, $label, $value, $isBig = false) {
        $this->SetXY($x, $y);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(100);
        $this->Cell(40, 4, $label, 0, 1);
        
        $this->SetXY($x, $y + 5);
        $this->SetTextColor(0);
        if ($isBig) {
            $this->SetFont('Arial', 'B', 24);
            $this->SetTextColor(14, 165, 233);
        } else {
            $this->SetFont('Arial', 'B', 12);
        }
        $this->Cell(40, 6, utf8_decode($value), 0, 1);
    }
}
?>