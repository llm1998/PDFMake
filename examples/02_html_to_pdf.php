<?php

/**
 * Example 2: HTML to PDF
 *
 * Demonstrates converting HTML content (including tables, styles, images) to PDF.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use LMoreli\LaravelPDF\PDFDocument;

$html = <<<HTML
<style>
    h1 { color: #1a56db; font-size: 24px; }
    h2 { color: #374151; font-size: 18px; border-bottom: 2px solid #e5e7eb; padding-bottom: 5px; }
    p { font-size: 11px; color: #4b5563; line-height: 1.6; }
    .highlight { background-color: #fef3c7; padding: 10px; border-left: 4px solid #f59e0b; margin: 10px 0; }
    table { width: 100%; border-collapse: collapse; margin: 15px 0; }
    th { background-color: #1a56db; color: white; padding: 8px; text-align: left; font-size: 11px; }
    td { padding: 8px; border-bottom: 1px solid #e5e7eb; font-size: 10px; }
    tr:nth-child(even) { background-color: #f9fafb; }
    .footer-text { text-align: center; font-size: 9px; color: #9ca3af; margin-top: 30px; }
</style>

<h1>Relatório de Vendas - Fevereiro 2026</h1>

<p>Este relatório apresenta os dados consolidados de vendas do mês de fevereiro de 2026, 
incluindo análise por região e categoria de produto.</p>

<div class="highlight">
    <strong>Destaque:</strong> O faturamento total do mês foi de <strong>R$ 1.250.000,00</strong>, 
    representando um crescimento de <strong>15%</strong> em relação ao mês anterior.
</div>

<h2>Vendas por Região</h2>

<table>
    <thead>
        <tr>
            <th>Região</th>
            <th>Vendas (R$)</th>
            <th>% do Total</th>
            <th>Crescimento</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Sudeste</td>
            <td>R$ 500.000,00</td>
            <td>40%</td>
            <td>+12%</td>
        </tr>
        <tr>
            <td>Sul</td>
            <td>R$ 312.500,00</td>
            <td>25%</td>
            <td>+18%</td>
        </tr>
        <tr>
            <td>Nordeste</td>
            <td>R$ 250.000,00</td>
            <td>20%</td>
            <td>+22%</td>
        </tr>
        <tr>
            <td>Centro-Oeste</td>
            <td>R$ 125.000,00</td>
            <td>10%</td>
            <td>+8%</td>
        </tr>
        <tr>
            <td>Norte</td>
            <td>R$ 62.500,00</td>
            <td>5%</td>
            <td>+5%</td>
        </tr>
    </tbody>
</table>

<h2>Vendas por Categoria</h2>

<table>
    <thead>
        <tr>
            <th>Categoria</th>
            <th>Quantidade</th>
            <th>Receita</th>
            <th>Ticket Médio</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Eletrônicos</td>
            <td>1.250</td>
            <td>R$ 625.000,00</td>
            <td>R$ 500,00</td>
        </tr>
        <tr>
            <td>Vestuário</td>
            <td>3.125</td>
            <td>R$ 312.500,00</td>
            <td>R$ 100,00</td>
        </tr>
        <tr>
            <td>Alimentos</td>
            <td>6.250</td>
            <td>R$ 187.500,00</td>
            <td>R$ 30,00</td>
        </tr>
        <tr>
            <td>Outros</td>
            <td>2.500</td>
            <td>R$ 125.000,00</td>
            <td>R$ 50,00</td>
        </tr>
    </tbody>
</table>

<p class="footer-text">
    Documento gerado automaticamente pelo sistema LaravelPDF em 28/02/2026.<br>
    Este relatório é confidencial e destinado apenas ao uso interno.
</p>
HTML;

$pdf = PDFDocument::fromHTML($html)
    ->setDocumentInfo(
        title: 'Relatório de Vendas - Fev 2026',
        author: 'Sistema de Vendas',
    );

$outputPath = __DIR__ . '/output/example_html.pdf';
$pdf->save($outputPath);

echo "PDF (HTML) gerado com sucesso: {$outputPath}\n";
