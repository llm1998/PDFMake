<?php

/**
 * Example 3: Dual Digital Signatures
 *
 * Demonstrates signing a PDF with TWO digital signatures
 * using separate certificates (PFX/PEM).
 *
 * This is the key differentiator of LaravelPDF vs TCPDF.
 *
 * IMPORTANT: To run this example, you need two valid PFX certificate files.
 * You can generate test certificates using the commands below:
 *
 * # Generate Certificate 1 (self-signed for testing)
 * openssl req -x509 -newkey rsa:2048 -keyout key1.pem -out cert1.pem -days 365 -nodes \
 *   -subj "/CN=Signer One/O=Company A/C=BR"
 * openssl pkcs12 -export -out cert1.pfx -inkey key1.pem -in cert1.pem -passout pass:test123
 *
 * # Generate Certificate 2 (self-signed for testing)
 * openssl req -x509 -newkey rsa:2048 -keyout key2.pem -out cert2.pem -days 365 -nodes \
 *   -subj "/CN=Signer Two/O=Company B/C=BR"
 * openssl pkcs12 -export -out cert2.pfx -inkey key2.pem -in cert2.pem -passout pass:test456
 */

require_once __DIR__ . '/../vendor/autoload.php';

use LMoreli\LaravelPDF\PDFDocument;
use LMoreli\LaravelPDF\Support\Certificate;
use LMoreli\LaravelPDF\Signature\SignatureAppearance;
use LMoreli\LaravelPDF\Enums\CertificatePermission;

// --- Configuration ---
// Adjust these paths to your certificate files
$cert1Path = __DIR__ . '/certs/cert1.pfx';
$cert1Password = 'test123';

$cert2Path = __DIR__ . '/certs/cert2.pfx';
$cert2Password = 'test456';

// Check if test certs exist
if (!file_exists($cert1Path) || !file_exists($cert2Path)) {
    echo "⚠️  Certificate files not found. Generating test certificates...\n";

    @mkdir(__DIR__ . '/certs', 0755, true);

    // Generate test certificate 1
    $key1 = openssl_pkey_new(['private_key_bits' => 2048]);
    $csr1 = openssl_csr_new([
        'CN' => 'Signer One - Diretor',
        'O' => 'Empresa ABC Ltda',
        'L' => 'São Paulo',
        'ST' => 'SP',
        'C' => 'BR',
    ], $key1);
    $cert1 = openssl_csr_sign($csr1, null, $key1, 365);
    openssl_pkcs12_export_to_file($cert1, $cert1Path, $key1, $cert1Password);

    // Generate test certificate 2
    $key2 = openssl_pkey_new(['private_key_bits' => 2048]);
    $csr2 = openssl_csr_new([
        'CN' => 'Signer Two - Gerente',
        'O' => 'Empresa XYZ Ltda',
        'L' => 'Rio de Janeiro',
        'ST' => 'RJ',
        'C' => 'BR',
    ], $key2);
    $cert2 = openssl_csr_sign($csr2, null, $key2, 365);
    openssl_pkcs12_export_to_file($cert2, $cert2Path, $key2, $cert2Password);

    echo "✅ Test certificates generated.\n\n";
}

// --- Load Certificates ---
$certificate1 = Certificate::fromPFX($cert1Path, $cert1Password);
$certificate2 = Certificate::fromPFX($cert2Path, $cert2Password);

// Validate certificates
echo "Certificate 1: {$certificate1->getSubjectName()}\n";
echo "  Valid: " . ($certificate1->isValid() ? 'Yes' : 'No') . "\n";

echo "Certificate 2: {$certificate2->getSubjectName()}\n";
echo "  Valid: " . ($certificate2->isValid() ? 'Yes' : 'No') . "\n\n";

// --- Create and Sign the PDF ---
$pdf = PDFDocument::create()
    ->setDocumentInfo(
        title: 'Contrato Assinado Digitalmente',
        author: 'LaravelPDF',
        subject: 'Contrato com dupla assinatura digital',
    )
    ->showHeader(false)
    ->showFooter(false)
    ->setMargins(20, 20, 20)
    ->setAutoPageBreak(true, 25);

// Page 1: Contract content
$pdf->addPage()
    ->setFont('helvetica', 'B', 18)
    ->setTextColorHex('#1a56db')
    ->cell(0, 12, 'CONTRATO DE PRESTAÇÃO DE SERVIÇOS', 0, 1, 'C')
    ->lineBreak(5);

$contractHtml = <<<HTML
<style>
    p { font-size: 11px; line-height: 1.8; text-align: justify; margin-bottom: 8px; }
    .clause { font-weight: bold; color: #1a56db; }
</style>

<p><span class="clause">CLÁUSULA 1ª - DO OBJETO:</span> O presente contrato tem por objeto a 
prestação de serviços de consultoria em tecnologia da informação, conforme especificações 
detalhadas no Anexo I deste instrumento.</p>

<p><span class="clause">CLÁUSULA 2ª - DO PRAZO:</span> O presente contrato terá vigência de 
12 (doze) meses, contados a partir da data de assinatura, podendo ser renovado por iguais 
períodos mediante acordo entre as partes.</p>

<p><span class="clause">CLÁUSULA 3ª - DO VALOR:</span> Pelos serviços prestados, a CONTRATANTE 
pagará à CONTRATADA o valor mensal de R$ 15.000,00 (quinze mil reais), totalizando R$ 180.000,00 
(cento e oitenta mil reais) ao longo do período contratual.</p>

<p><span class="clause">CLÁUSULA 4ª - DAS OBRIGAÇÕES:</span> Ambas as partes comprometem-se a 
cumprir fielmente as condições estabelecidas neste contrato, agindo sempre com boa-fé e respeito mútuo.</p>

<p><span class="clause">CLÁUSULA 5ª - DA RESCISÃO:</span> O presente contrato poderá ser rescindido 
por qualquer das partes, mediante notificação por escrito com antecedência mínima de 30 (trinta) dias.</p>

<p><span class="clause">CLÁUSULA 6ª - DO FORO:</span> Fica eleito o foro da Comarca de São Paulo/SP 
para dirimir quaisquer dúvidas ou litígios decorrentes do presente contrato.</p>

<br><br>

<p style="text-align: center; font-size: 10px; color: #6b7280;">
São Paulo, 28 de fevereiro de 2026.
</p>

<br><br>

<table style="width: 100%;">
    <tr>
        <td style="width: 50%; text-align: center; border-top: 1px solid #000; padding-top: 5px;">
            <strong>CONTRATANTE</strong><br>
            <span style="font-size: 10px;">Empresa ABC Ltda</span><br>
            <span style="font-size: 9px; color: #6b7280;">(Assinatura Digital - Certificado 1)</span>
        </td>
        <td style="width: 50%; text-align: center; border-top: 1px solid #000; padding-top: 5px;">
            <strong>CONTRATADA</strong><br>
            <span style="font-size: 10px;">Empresa XYZ Ltda</span><br>
            <span style="font-size: 9px; color: #6b7280;">(Assinatura Digital - Certificado 2)</span>
        </td>
    </tr>
</table>
HTML;

$pdf->writeHTML($contractHtml);

// --- Apply Dual Signatures ---
// Signature 1: Certification (primary) - visible on page 1
$pdf->addCertificationSignature(
    certificate: $certificate1,
    appearance: SignatureAppearance::at(
        x: 15, y: 240, width: 80, height: 20,
        page: 1, name: 'Assinatura Contratante',
    ),
    permission: CertificatePermission::FormFillingAndSigning,
    info: [
        'Name' => $certificate1->getSubjectName(),
        'Reason' => 'Certificação do contrato como Contratante',
        'Location' => 'São Paulo, SP, Brasil',
        'ContactInfo' => 'contato@empresaabc.com.br',
    ],
);

// Signature 2: Approval (secondary) - visible on page 1
$pdf->addApprovalSignature(
    certificate: $certificate2,
    appearance: SignatureAppearance::at(
        x: 105, y: 240, width: 80, height: 20,
        page: 1, name: 'Assinatura Contratada',
    ),
    info: [
        'Name' => $certificate2->getSubjectName(),
        'Reason' => 'Aprovação do contrato como Contratada',
        'Location' => 'Rio de Janeiro, RJ, Brasil',
        'ContactInfo' => 'contato@empresaxyz.com.br',
    ],
);

// Save the signed PDF
@mkdir(__DIR__ . '/output', 0755, true);
$outputPath = __DIR__ . '/output/example_dual_signatures.pdf';
$pdf->save($outputPath);

echo "✅ PDF com dupla assinatura digital gerado: {$outputPath}\n";
echo "   Assinatura 1: {$certificate1->getSubjectName()} (Certificação)\n";
echo "   Assinatura 2: {$certificate2->getSubjectName()} (Aprovação)\n";
echo "\nAbra o PDF no Adobe Acrobat para verificar as assinaturas digitais.\n";
