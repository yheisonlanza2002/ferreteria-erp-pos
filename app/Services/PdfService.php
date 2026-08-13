<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Genera PDFs (facturas, bouchers, compras) desde vistas HTML con dompdf.
 * Inyecta el logo de la empresa como base64 para que funcione offline.
 */
class PdfService
{
    protected array $empresa;

    public function __construct(?array $empresa = null)
    {
        $this->empresa = $empresa ?? (new \App\Models\EnterpriseModel())->firstCompany() ?? [];
    }

    /**
     * Renderiza una vista a PDF y devuelve el contenido binario.
     */
    public function render(string $view, array $data = [], array $options = []): string
    {
        $data['empresa'] = $this->empresa;
        $data['logo_b64'] = $this->logoBase64();

        $html = view($view, $data);

        $opts = new Options();
        $opts->set('isRemoteEnabled', false);
        $opts->set('isHtml5ParserEnabled', true);
        $opts->set('defaultFont', 'DejaVu Sans');
        $opts->set('isPhpEnabled', false);
        $opts->set('tempDir', WRITEPATH . 'cache/dompdf');
        $opts->set('fontDir', WRITEPATH . 'cache/dompdf/fonts');

        $dompdf = new Dompdf($opts);
        $dompdf->loadHtml($html, 'UTF-8');

        // dompdf 3.x: si el tamaño es un array custom va [minx, miny, width, height] en pt
        $paper = $options['paper'] ?? 'A4';
        if (is_array($paper) && count($paper) === 2) {
            $paper = [0, 0, (float) $paper[0], (float) $paper[1]];
        }

        $dompdf->setPaper($paper, $options['orientation'] ?? 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Envía el PDF al navegador (inline). Devuelve la Response lista para retornar.
     */
    public function stream(string $view, array $data, string $filename, array $options = []): \CodeIgniter\HTTP\ResponseInterface
    {
        $pdf = $this->render($view, $data, $options);
        $response = service('response');
        $response->setHeader('Content-Type', 'application/pdf');
        $response->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
        $response->setHeader('Content-Length', (string) strlen($pdf));
        $response->setBody($pdf);

        return $response;
    }

    /**
     * Devuelve el logo como data URI (base64) o cadena vacía si no existe.
     */
    protected function logoBase64(): string
    {
        $path = $this->logoPath();
        if ($path === null || ! is_file($path)) {
            return '';
        }

        $mime = mime_content_type($path) ?: 'image/png';
        $b64  = base64_encode((string) file_get_contents($path));

        return 'data:' . $mime . ';base64,' . $b64;
    }

    protected function logoPath(): ?string
    {
        $logo = $this->empresa['logo'] ?? null;
        if (empty($logo)) {
            return null;
        }

        $file = FCPATH . ltrim($logo, '/');
        return is_file($file) ? $file : null;
    }
}
