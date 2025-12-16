<?php
// Simple wrapper for PDF generation. 
// Requires FPDF library to be present in libraries/fpdf/fpdf.php
// If not present, it will try to handle gracefully or throw error.

class PDFGenerator {
    private $pdf;

    public function __construct() {
        $fpdfPath = __DIR__ . '/fpdf/fpdf.php';
        if (file_exists($fpdfPath)) {
            require_once $fpdfPath;
            $this->pdf = new FPDF();
        } else {
            // Fallback or error
            // For now we will assume it exists or user will add it.
            // We can also use a simple class if FPDF is not found to avoid fatal error during dev
            if (!class_exists('FPDF')) {
                eval('class FPDF { 
                    function AddPage(){} 
                    function SetFont($f,$s,$z){} 
                    function Cell($w,$h,$t,$b,$l,$a){} 
                    function Output(){ echo "PDF Library missing. Please install FPDF."; } 
                }');
            }
            $this->pdf = new FPDF();
        }
    }

    public function generateReport($title, $header, $data) {
        $this->pdf->AddPage();
        $this->pdf->SetFont('Arial', 'B', 16);
        $this->pdf->Cell(0, 10, utf8_decode($title), 0, 1, 'C');
        $this->pdf->Ln(10);

        $this->pdf->SetFont('Arial', 'B', 12);
        // Header
        foreach ($header as $col) {
            $this->pdf->Cell(40, 10, utf8_decode($col), 1);
        }
        $this->pdf->Ln();

        $this->pdf->SetFont('Arial', '', 12);
        // Data
        foreach ($data as $row) {
            foreach ($row as $item) {
                $this->pdf->Cell(40, 10, utf8_decode($item), 1);
            }
            $this->pdf->Ln();
        }

        $this->pdf->Output();
    }
}
?>
