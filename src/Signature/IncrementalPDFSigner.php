<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Signature;

use LMoreli\LaravelPDF\Enums\CertificatePermission;
use LMoreli\LaravelPDF\Enums\SignatureType;
use LMoreli\LaravelPDF\Exceptions\SignatureException;
use LMoreli\LaravelPDF\Support\Certificate;

/**
 * Handles applying digital signatures to existing PDF documents
 * using incremental updates (PDF appending).
 *
 * This is the core engine that enables multiple signatures on a single PDF.
 * Each signature is applied as an incremental update, preserving all
 * previous signatures and document content.
 *
 * PDF Incremental Update Structure:
 * ┌──────────────────────────┐
 * │ Original PDF Content     │ ← Untouched
 * │ %%EOF                    │
 * ├──────────────────────────┤
 * │ New/Modified Objects     │ ← Signature dict, updated AcroForm
 * │ Updated Xref Table       │
 * │ Updated Trailer          │
 * │ %%EOF                    │
 * └──────────────────────────┘
 */
class IncrementalPDFSigner
{
    /** Placeholder for the PKCS#7 signature bytes */
    private const BYTERANGE_PLACEHOLDER = '/ByteRange[0 ********** ********** **********]';

    /** Default maximum hex length for the signature content */
    private const DEFAULT_MAX_SIG_LENGTH = 32768;

    private string $pdfContent;
    private int $maxSignatureLength;

    /** Parsed PDF structure */
    private array $xrefTable = [];
    private array $trailer = [];
    private int $lastXrefOffset = 0;
    private int $nextObjectId = 0;
    private int $originalLength = 0;

    public function __construct(string $pdfContent, int $maxSignatureLength = self::DEFAULT_MAX_SIG_LENGTH)
    {
        $this->pdfContent = $pdfContent;
        $this->maxSignatureLength = $maxSignatureLength;
        $this->originalLength = strlen($pdfContent);
        $this->parsePDF();
    }

    /**
     * Apply a digital signature via incremental update.
     *
     * @param DigitalSignature $signature The signature configuration
     * @return string The signed PDF content
     * @throws SignatureException
     */
    public function sign(DigitalSignature $signature): string
    {
        $this->maxSignatureLength = $signature->maxSignatureLength;

        // Step 1: Create signature objects
        $sigFieldObjId = $this->nextObjectId++;
        $sigDictObjId = $this->nextObjectId++;

        // Step 2: Build signature dictionary with ByteRange placeholder
        $sigDict = $this->buildSignatureDictionary($sigDictObjId, $signature);

        // Step 3: Build signature field (widget annotation)
        $sigField = $this->buildSignatureField($sigFieldObjId, $sigDictObjId, $signature);

        // Step 4: Build updated AcroForm
        $acroFormObjId = $this->nextObjectId++;
        $acroForm = $this->buildUpdatedAcroForm($acroFormObjId, $sigFieldObjId, $signature);

        // Step 5: Build updated page object (add annotation reference)
        $pageUpdates = $this->buildPageAnnotationUpdate($sigFieldObjId, $signature);

        // Step 6: Build catalog update (for Perms/DocMDP on certification signatures)
        $catalogUpdate = '';
        $catalogObjId = null;
        if ($signature->type === SignatureType::Certification) {
            $catalogObjId = $this->nextObjectId++;
            $catalogUpdate = $this->buildCatalogUpdate($catalogObjId, $acroFormObjId, $sigDictObjId, $signature);
        }

        // Step 7: Assemble the incremental update
        $newObjects = $sigField . $sigDict . $acroForm . $pageUpdates . $catalogUpdate;
        $incrementalUpdate = $this->assembleIncrementalUpdate(
            $newObjects,
            $sigFieldObjId,
            $sigDictObjId,
            $acroFormObjId,
            $catalogObjId,
            $pageUpdates,
            $signature,
        );

        // Step 8: Combine original PDF with incremental update
        $fullPdf = $this->pdfContent . $incrementalUpdate;

        // Step 9: Calculate ByteRange and sign
        $signedPdf = $this->applyPKCS7Signature($fullPdf, $signature);

        // Update internal state for potential further signatures
        $this->pdfContent = $signedPdf;
        $this->originalLength = strlen($signedPdf);
        $this->parsePDF();

        return $signedPdf;
    }

    /**
     * Parse the existing PDF to extract xref table and trailer.
     */
    private function parsePDF(): void
    {
        // Reset state for fresh parsing
        $this->xrefTable = [];
        $this->trailer = [];
        $this->visitedXrefOffsets = [];

        // Find startxref
        $startxrefPos = strrpos($this->pdfContent, 'startxref');
        if ($startxrefPos === false) {
            throw new SignatureException('Invalid PDF: cannot find startxref');
        }

        // Extract xref offset
        $afterStartxref = substr($this->pdfContent, $startxrefPos + 9);
        preg_match('/\s*(\d+)/', $afterStartxref, $matches);
        if (empty($matches[1])) {
            throw new SignatureException('Invalid PDF: cannot parse startxref offset');
        }
        $this->lastXrefOffset = (int) $matches[1];

        // Parse xref table
        $this->parseXrefTable($this->lastXrefOffset);

        // Determine next object ID
        $this->nextObjectId = max(array_keys($this->xrefTable)) + 1;
        if (isset($this->trailer['Size'])) {
            $this->nextObjectId = max($this->nextObjectId, (int) $this->trailer['Size']);
        }
    }

    /** @var array<int, bool> Track visited xref offsets to prevent infinite recursion */
    private array $visitedXrefOffsets = [];

    /**
     * Parse xref table starting at given offset.
     */
    private function parseXrefTable(int $offset): void
    {
        // Guard against infinite recursion (circular Prev pointers)
        if (isset($this->visitedXrefOffsets[$offset])) {
            return;
        }
        $this->visitedXrefOffsets[$offset] = true;

        $content = substr($this->pdfContent, $offset);

        // Check if it's a cross-reference stream (xref stream) instead of traditional table
        if (!str_starts_with(trim($content), 'xref')) {
            // Try to parse as xref stream
            $this->parseXrefStream($offset);

            // Follow Prev pointer if found by xref stream parser
            if (isset($this->trailer['Prev'])) {
                $prevOffset = (int) $this->trailer['Prev'];
                unset($this->trailer['Prev']);
                $this->parseXrefTable($prevOffset);
            }
            return;
        }

        // Traditional xref table — limit lines to trailer section only
        $trailerPos = strpos($content, 'trailer');
        $xrefSection = $trailerPos !== false ? substr($content, 0, $trailerPos) : $content;
        $lines = explode("\n", $xrefSection);
        $lineIndex = 1; // Skip 'xref' line

        while ($lineIndex < count($lines)) {
            $line = trim($lines[$lineIndex]);

            if ($line === '' || str_starts_with($line, 'trailer')) {
                $lineIndex++;
                continue;
            }

            // Subsection header: startId count
            if (preg_match('/^(\d+)\s+(\d+)$/', $line, $matches)) {
                $startId = (int) $matches[1];
                $count = (int) $matches[2];
                $lineIndex++;

                for ($i = 0; $i < $count && $lineIndex < count($lines); $i++) {
                    $entryLine = trim($lines[$lineIndex]);
                    if (preg_match('/^(\d{10})\s+(\d{5})\s+([fn])/', $entryLine, $entryMatch)) {
                        $objOffset = (int) $entryMatch[1];
                        $generation = (int) $entryMatch[2];
                        $inUse = $entryMatch[3] === 'n';

                        if ($inUse && !isset($this->xrefTable[$startId + $i])) {
                            $this->xrefTable[$startId + $i] = [
                                'offset' => $objOffset,
                                'generation' => $generation,
                            ];
                        }
                    }
                    $lineIndex++;
                }
            } else {
                $lineIndex++;
            }
        }

        // Parse trailer
        if ($trailerPos !== false) {
            $trailerContent = substr($content, $trailerPos);
            $this->parseTrailer($trailerContent);
        }

        // Follow Prev pointer for older xref sections (consume it to prevent re-entry)
        if (isset($this->trailer['Prev'])) {
            $prevOffset = (int) $this->trailer['Prev'];
            unset($this->trailer['Prev']);
            $this->parseXrefTable($prevOffset);
        }
    }

    /**
     * Parse a cross-reference stream object.
     */
    private function parseXrefStream(int $offset): void
    {
        // For xref streams, we need to parse the stream object
        // This is a simplified parser that extracts the trailer-equivalent dictionary
        $content = substr($this->pdfContent, $offset, 4096);

        // Extract the dictionary from the stream object
        if (preg_match('/<<(.+?)>>/s', $content, $matches)) {
            $dict = $matches[1];

            // Extract Size
            if (preg_match('/\/Size\s+(\d+)/', $dict, $sizeMatch)) {
                $this->trailer['Size'] = (int) $sizeMatch[1];
            }

            // Extract Root
            if (preg_match('/\/Root\s+(\d+)\s+\d+\s+R/', $dict, $rootMatch)) {
                $this->trailer['Root'] = (int) $rootMatch[1];
            }

            // Extract Info
            if (preg_match('/\/Info\s+(\d+)\s+\d+\s+R/', $dict, $infoMatch)) {
                $this->trailer['Info'] = (int) $infoMatch[1];
            }

            // Extract ID
            if (preg_match('/\/ID\s*\[([^\]]+)\]/', $dict, $idMatch)) {
                $this->trailer['ID'] = trim($idMatch[1]);
            }

            // Extract Prev
            if (preg_match('/\/Prev\s+(\d+)/', $dict, $prevMatch)) {
                $this->trailer['Prev'] = (int) $prevMatch[1];
            }
        }

        // Build xref table from the stream data
        // For simplicity, do a full scan for object positions
        $this->scanForObjects();
    }

    /**
     * Scan the entire PDF for object definitions (fallback method).
     * Uses incremental preg_match to avoid massive memory allocation.
     */
    private function scanForObjects(): void
    {
        $pattern = '/(\d+)\s+(\d+)\s+obj\b/';
        $offset = 0;
        $length = strlen($this->pdfContent);

        while ($offset < $length) {
            if (!preg_match($pattern, $this->pdfContent, $match, PREG_OFFSET_CAPTURE, $offset)) {
                break;
            }

            $objId = (int) $match[1][0];
            $generation = (int) $match[2][0];
            $objOffset = (int) $match[0][1];

            $this->xrefTable[$objId] = [
                'offset' => $objOffset,
                'generation' => $generation,
            ];

            // Move past this match
            $offset = $objOffset + strlen($match[0][0]);
        }
    }

    /**
     * Parse trailer dictionary.
     */
    private function parseTrailer(string $content): void
    {
        // Extract dictionary between << and >>
        if (preg_match('/<<(.+?)>>/s', $content, $matches)) {
            $dict = $matches[1];

            if (preg_match('/\/Size\s+(\d+)/', $dict, $m)) {
                $this->trailer['Size'] = (int) $m[1];
            }
            if (preg_match('/\/Root\s+(\d+)\s+\d+\s+R/', $dict, $m)) {
                $this->trailer['Root'] = (int) $m[1];
            }
            if (preg_match('/\/Info\s+(\d+)\s+\d+\s+R/', $dict, $m)) {
                $this->trailer['Info'] = (int) $m[1];
            }
            if (preg_match('/\/ID\s*\[([^\]]+)\]/', $dict, $m)) {
                $this->trailer['ID'] = trim($m[1]);
            }
            if (preg_match('/\/Prev\s+(\d+)/', $dict, $m)) {
                $this->trailer['Prev'] = (int) $m[1];
            }
        }
    }

    /**
     * Read a specific PDF object content.
     */
    private function readObject(int $objId): string
    {
        if (!isset($this->xrefTable[$objId])) {
            return '';
        }

        $offset = $this->xrefTable[$objId]['offset'];
        $content = substr($this->pdfContent, $offset, 65536);

        $endObj = strpos($content, 'endobj');
        if ($endObj !== false) {
            return substr($content, 0, $endObj + 6);
        }

        return $content;
    }

    /**
     * Find the catalog (root) object ID.
     */
    private function findCatalogId(): int
    {
        return (int) ($this->trailer['Root'] ?? 1);
    }

    /**
     * Find existing AcroForm fields from the catalog.
     */
    private function findExistingAcroFormFields(): array
    {
        $catalogId = $this->findCatalogId();
        $catalogObj = $this->readObject($catalogId);

        // Check for AcroForm reference
        if (preg_match('/\/AcroForm\s+(\d+)\s+\d+\s+R/', $catalogObj, $matches)) {
            $acroFormObj = $this->readObject((int) $matches[1]);
            return $this->extractFieldReferences($acroFormObj);
        }

        // Check for inline AcroForm
        if (preg_match('/\/AcroForm\s*<<(.+?)>>/s', $catalogObj, $matches)) {
            return $this->extractFieldReferences($matches[1]);
        }

        return [];
    }

    /**
     * Extract /Fields references from AcroForm content.
     */
    private function extractFieldReferences(string $content): array
    {
        $fields = [];
        if (preg_match('/\/Fields\s*\[([^\]]*)\]/', $content, $matches)) {
            preg_match_all('/(\d+)\s+\d+\s+R/', $matches[1], $refMatches);
            foreach ($refMatches[1] as $ref) {
                $fields[] = (int) $ref;
            }
        }
        return $fields;
    }

    /**
     * Resolve the target page number for the signature appearance.
     */
    private function resolvePageNumber(DigitalSignature $signature): int
    {
        $page = $signature->appearance->page;

        if ($page === -1) {
            // Find total page count
            $totalPages = $this->countPages();
            return $totalPages;
        }

        return max(1, $page);
    }

    /**
     * Count pages in the PDF.
     */
    private function countPages(): int
    {
        // Look for /Pages object with /Count
        $catalogId = $this->findCatalogId();
        $catalogObj = $this->readObject($catalogId);

        if (preg_match('/\/Pages\s+(\d+)\s+\d+\s+R/', $catalogObj, $matches)) {
            $pagesObj = $this->readObject((int) $matches[1]);
            if (preg_match('/\/Count\s+(\d+)/', $pagesObj, $countMatch)) {
                return (int) $countMatch[1];
            }
        }

        // Fallback: count /Type /Page objects
        return preg_match_all('/\/Type\s*\/Page[^s]/', $this->pdfContent);
    }

    /**
     * Find the page object ID for a given page number.
     */
    private function findPageObjectId(int $pageNumber): int
    {
        $catalogId = $this->findCatalogId();
        $catalogObj = $this->readObject($catalogId);

        // Get Pages object
        if (!preg_match('/\/Pages\s+(\d+)\s+\d+\s+R/', $catalogObj, $matches)) {
            throw new SignatureException('Cannot find Pages object in catalog');
        }

        $pagesId = (int) $matches[1];
        return $this->findPageInTree($pagesId, $pageNumber);
    }

    /**
     * Recursively find a page in the page tree.
     */
    private function findPageInTree(int $nodeId, int $targetPage, int &$currentPage = 0): int
    {
        $nodeObj = $this->readObject($nodeId);

        // If this is a leaf page
        if (preg_match('/\/Type\s*\/Page[^s]/', $nodeObj)) {
            $currentPage++;
            if ($currentPage === $targetPage) {
                return $nodeId;
            }
            return 0;
        }

        // This is a /Pages node - get kids
        if (preg_match('/\/Kids\s*\[([^\]]*)\]/', $nodeObj, $matches)) {
            preg_match_all('/(\d+)\s+\d+\s+R/', $matches[1], $kidMatches);

            foreach ($kidMatches[1] as $kidId) {
                $result = $this->findPageInTree((int) $kidId, $targetPage, $currentPage);
                if ($result > 0) {
                    return $result;
                }
            }
        }

        return 0;
    }

    /**
     * Get existing annotation references for a page.
     */
    private function getPageAnnotations(int $pageObjId): array
    {
        $pageObj = $this->readObject($pageObjId);
        $annots = [];

        if (preg_match('/\/Annots\s*\[([^\]]*)\]/', $pageObj, $matches)) {
            preg_match_all('/(\d+)\s+\d+\s+R/', $matches[1], $refMatches);
            foreach ($refMatches[1] as $ref) {
                $annots[] = (int) $ref;
            }
        }

        return $annots;
    }

    /**
     * Build the signature dictionary object (/Type /Sig).
     */
    private function buildSignatureDictionary(int $objId, DigitalSignature $signature): string
    {
        $out = "{$objId} 0 obj\n<<\n";
        $out .= "/Type /Sig\n";
        $out .= "/Filter /Adobe.PPKLite\n";
        $out .= "/SubFilter /adbe.pkcs7.detached\n";
        $out .= self::BYTERANGE_PLACEHOLDER . "\n";
        $out .= "/Contents<" . str_repeat('0', $this->maxSignatureLength) . ">\n";

        // Reference transform for certification signatures
        if ($signature->type === SignatureType::Certification) {
            $out .= "/Reference [<</Type /SigRef /TransformMethod /DocMDP ";
            $out .= "/TransformParams <</Type /TransformParams /P {$signature->permission->value} /V /1.2>>>>]\n";
        }

        // Signature info
        $name = $this->pdfEscape($signature->getSignerName());
        $out .= "/Name ({$name})\n";

        if ($reason = $signature->getReason()) {
            $out .= "/Reason (" . $this->pdfEscape($reason) . ")\n";
        }

        if ($location = $signature->getLocation()) {
            $out .= "/Location (" . $this->pdfEscape($location) . ")\n";
        }

        if ($contactInfo = $signature->getContactInfo()) {
            $out .= "/ContactInfo (" . $this->pdfEscape($contactInfo) . ")\n";
        }

        $out .= "/M (D:" . date('YmdHisO') . ")\n";
        $out .= ">>\nendobj\n";

        return $out;
    }

    /**
     * Build the signature field widget annotation.
     */
    private function buildSignatureField(int $fieldObjId, int $sigDictObjId, DigitalSignature $signature): string
    {
        $pageNumber = $this->resolvePageNumber($signature);
        $pageObjId = $this->findPageObjectId($pageNumber);

        $appearance = $signature->appearance;
        $name = $appearance->name ?: ('Signature ' . ($signature->type === SignatureType::Certification ? 'Cert' : 'Approval'));

        // Convert coordinates to PDF points (assuming mm)
        $k = 72.0 / 25.4; // mm to points conversion
        $x1 = round($appearance->x * $k, 2);
        $y1 = round($appearance->y * $k, 2);
        $x2 = round(($appearance->x + $appearance->width) * $k, 2);
        $y2 = round(($appearance->y + $appearance->height) * $k, 2);

        $rect = "{$x1} {$y1} {$x2} {$y2}";

        $out = "{$fieldObjId} 0 obj\n<<\n";
        $out .= "/Type /Annot\n";
        $out .= "/Subtype /Widget\n";
        $out .= "/Rect [{$rect}]\n";
        $out .= "/P {$pageObjId} 0 R\n";
        $out .= "/F 4\n";
        $out .= "/FT /Sig\n";
        $out .= "/T (" . $this->pdfEscape($name) . ")\n";
        $out .= "/Ff 0\n";
        $out .= "/V {$sigDictObjId} 0 R\n";
        $out .= ">>\nendobj\n";

        return $out;
    }

    /**
     * Build updated AcroForm object.
     */
    private function buildUpdatedAcroForm(int $objId, int $newFieldId, DigitalSignature $signature): string
    {
        $existingFields = $this->findExistingAcroFormFields();
        $allFields = array_merge($existingFields, [$newFieldId]);

        $fieldsStr = implode(' ', array_map(fn($id) => "{$id} 0 R", $allFields));

        $out = "{$objId} 0 obj\n<<\n";
        $out .= "/Fields [{$fieldsStr}]\n";
        $out .= "/NeedAppearances false\n";
        $out .= "/SigFlags 3\n"; // SignaturesExist + AppendOnly
        $out .= "/DA (/Helvetica 0 Tf 0 g)\n";
        $out .= "/Q 0\n";
        $out .= ">>\nendobj\n";

        return $out;
    }

    /**
     * Build page annotation update to include the signature field.
     */
    private function buildPageAnnotationUpdate(int $sigFieldObjId, DigitalSignature $signature): string
    {
        $pageNumber = $this->resolvePageNumber($signature);
        $pageObjId = $this->findPageObjectId($pageNumber);

        // Get existing annotations
        $existingAnnots = $this->getPageAnnotations($pageObjId);
        $allAnnots = array_merge($existingAnnots, [$sigFieldObjId]);
        $annotsStr = implode(' ', array_map(fn($id) => "{$id} 0 R", $allAnnots));

        // We need to rebuild the page object with the new annotations
        // Read the original page object and modify it
        $pageObj = $this->readObject($pageObjId);

        // Extract the dictionary content
        if (!preg_match('/<<(.+)>>/s', $pageObj, $matches)) {
            throw new SignatureException("Cannot parse page object {$pageObjId}");
        }

        $dictContent = $matches[1];

        // Replace or add /Annots
        if (preg_match('/\/Annots\s*\[[^\]]*\]/', $dictContent)) {
            $dictContent = preg_replace(
                '/\/Annots\s*\[[^\]]*\]/',
                "/Annots [{$annotsStr}]",
                $dictContent
            );
        } else {
            $dictContent .= "\n/Annots [{$annotsStr}]";
        }

        $out = "{$pageObjId} 0 obj\n<<{$dictContent}>>\nendobj\n";

        return $out;
    }

    /**
     * Build catalog update for certification signatures.
     */
    private function buildCatalogUpdate(int $objId, int $acroFormObjId, int $sigDictObjId, DigitalSignature $signature): string
    {
        $catalogId = $this->findCatalogId();
        $catalogObj = $this->readObject($catalogId);

        if (!preg_match('/<<(.+)>>/s', $catalogObj, $matches)) {
            throw new SignatureException("Cannot parse catalog object");
        }

        $dictContent = $matches[1];

        // Replace or add AcroForm reference
        if (preg_match('/\/AcroForm\s+\d+\s+\d+\s+R/', $dictContent)) {
            $dictContent = preg_replace('/\/AcroForm\s+\d+\s+\d+\s+R/', "/AcroForm {$acroFormObjId} 0 R", $dictContent);
        } elseif (preg_match('/\/AcroForm\s*<</', $dictContent)) {
            $dictContent = preg_replace('/\/AcroForm\s*<<[^>]*>>/', "/AcroForm {$acroFormObjId} 0 R", $dictContent);
        } else {
            $dictContent .= "\n/AcroForm {$acroFormObjId} 0 R";
        }

        // Add /Perms for DocMDP
        if ($signature->type === SignatureType::Certification) {
            if (preg_match('/\/Perms\s*<<[^>]*>>/', $dictContent)) {
                $dictContent = preg_replace('/\/Perms\s*<<[^>]*>>/', "/Perms <</DocMDP {$sigDictObjId} 0 R>>", $dictContent);
            } else {
                $dictContent .= "\n/Perms <</DocMDP {$sigDictObjId} 0 R>>";
            }
        }

        $out = "{$catalogId} 0 obj\n<<{$dictContent}>>\nendobj\n";

        return $out;
    }

    /**
     * Assemble the incremental update section.
     */
    private function assembleIncrementalUpdate(
        string $newObjects,
        int $sigFieldObjId,
        int $sigDictObjId,
        int $acroFormObjId,
        ?int $catalogObjId,
        string $pageUpdates,
        DigitalSignature $signature,
    ): string {
        $output = "\n";

        // Track object offsets relative to original document
        $objectOffsets = [];
        $currentOffset = $this->originalLength + 1; // +1 for the \n above

        // Write objects and track their positions
        $objects = $this->splitObjects($newObjects . ($catalogObjId ? '' : ''));

        foreach ($objects as $objStr) {
            if (preg_match('/^(\d+)\s+0\s+obj/', $objStr, $m)) {
                $objectOffsets[(int)$m[1]] = $currentOffset;
            }
            $output .= $objStr;
            $currentOffset += strlen($objStr);
        }

        // Write xref table
        $xrefOffset = $this->originalLength + strlen($output);
        $output .= "xref\n";

        // Write xref entries for each new/modified object
        $sortedIds = array_keys($objectOffsets);
        sort($sortedIds);

        // Group consecutive IDs into subsections
        $subsections = $this->groupConsecutiveIds($sortedIds);

        foreach ($subsections as [$startId, $ids]) {
            $output .= "{$startId} " . count($ids) . "\n";
            foreach ($ids as $id) {
                $output .= sprintf("%010d 00000 n \n", $objectOffsets[$id]);
            }
        }

        // Write trailer
        $newSize = $this->nextObjectId;
        $rootId = $catalogObjId ?? $this->findCatalogId();

        $output .= "trailer\n<<\n";
        $output .= "/Size {$newSize}\n";
        $output .= "/Root {$rootId} 0 R\n";

        if (isset($this->trailer['Info'])) {
            $output .= "/Info {$this->trailer['Info']} 0 R\n";
        }

        if (isset($this->trailer['ID'])) {
            $output .= "/ID [{$this->trailer['ID']}]\n";
        }

        $output .= "/Prev {$this->lastXrefOffset}\n";
        $output .= ">>\n";
        $output .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $output;
    }

    /**
     * Split a string of concatenated objects into individual objects.
     */
    private function splitObjects(string $objectsStr): array
    {
        $objects = [];
        $pattern = '/(\d+\s+0\s+obj\n.*?endobj\n)/s';
        preg_match_all($pattern, $objectsStr, $matches);

        return $matches[0] ?? [];
    }

    /**
     * Group consecutive IDs for xref subsections.
     */
    private function groupConsecutiveIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $subsections = [];
        $start = $ids[0];
        $group = [$ids[0]];

        for ($i = 1; $i < count($ids); $i++) {
            if ($ids[$i] === $ids[$i - 1] + 1) {
                $group[] = $ids[$i];
            } else {
                $subsections[] = [$start, $group];
                $start = $ids[$i];
                $group = [$ids[$i]];
            }
        }

        $subsections[] = [$start, $group];

        return $subsections;
    }

    /**
     * Apply PKCS#7 signature to the PDF.
     */
    private function applyPKCS7Signature(string $pdfContent, DigitalSignature $signature): string
    {
        $byterangeString = self::BYTERANGE_PLACEHOLDER;
        $byterangeStringLen = strlen($byterangeString);

        // Find the ByteRange placeholder (use the LAST one for incremental update)
        $byterangePos = strrpos($pdfContent, $byterangeString);

        if ($byterangePos === false) {
            throw new SignatureException('Cannot find ByteRange placeholder in PDF');
        }

        // Find the Contents hex string
        $contentsStart = strpos($pdfContent, '/Contents<', $byterangePos);
        if ($contentsStart === false) {
            throw new SignatureException('Cannot find Contents placeholder in PDF');
        }

        // Calculate positions
        $contentsHexStart = strpos($pdfContent, '<', $contentsStart);
        $contentsHexEnd = strpos($pdfContent, '>', $contentsHexStart);

        $byteRange = [
            0,                          // Start of file
            $contentsHexStart,          // Up to the < before hex
            $contentsHexEnd + 1,        // After the > after hex
            strlen($pdfContent) - $contentsHexEnd - 1, // Rest of file
        ];

        // Replace ByteRange placeholder with actual values
        $actualByteRange = sprintf(
            '/ByteRange[0 %d %d %d]',
            $byteRange[1],
            $byteRange[2],
            $byteRange[3]
        );
        $actualByteRange .= str_repeat(' ', $byterangeStringLen - strlen($actualByteRange));

        // Replace the LAST occurrence of the placeholder
        $lastPos = strrpos($pdfContent, $byterangeString);
        $pdfContent = substr_replace($pdfContent, $actualByteRange, $lastPos, $byterangeStringLen);

        // Extract the parts to sign (everything except the <hex> Contents)
        $dataToSign = substr($pdfContent, 0, $byteRange[1]) . substr($pdfContent, $byteRange[2]);

        // Sign with OpenSSL
        $signatureHex = $this->createPKCS7Signature($dataToSign, $signature);

        // Pad signature to max length
        $signatureHex = str_pad($signatureHex, $this->maxSignatureLength, '0');

        // Insert the signature
        $signedPdf = substr($pdfContent, 0, $byteRange[1])
            . '<' . $signatureHex . '>'
            . substr($pdfContent, $byteRange[2]);

        return $signedPdf;
    }

    /**
     * Create PKCS#7 detached signature using OpenSSL.
     */
    private function createPKCS7Signature(string $data, DigitalSignature $signature): string
    {
        $cert = $signature->certificate;

        // Write data to temp file
        $tempData = tempnam(sys_get_temp_dir(), 'pdfsig_data_');
        $tempSig = tempnam(sys_get_temp_dir(), 'pdfsig_sig_');

        if ($tempData === false || $tempSig === false) {
            throw new SignatureException('Cannot create temporary files for signing');
        }

        try {
            file_put_contents($tempData, $data);

            $certContent = $cert->certificate;
            $keyContent = $cert->getEffectivePrivateKey();

            // Prepare the private key
            $privateKey = $cert->password
                ? [$keyContent, $cert->password]
                : $keyContent;

            // Prepare extra certs
            $extraCerts = $cert->extraCerts ?: null;

            // If extraCerts is a file:// path, resolve it
            if ($extraCerts && str_starts_with($extraCerts, 'file://')) {
                $extraCerts = substr($extraCerts, 7);
            } elseif ($extraCerts && !file_exists($extraCerts)) {
                // It's PEM content, write to temp file
                $tempExtraCerts = tempnam(sys_get_temp_dir(), 'pdfsig_extra_');
                if ($tempExtraCerts === false) {
                    throw new SignatureException('Cannot create temp file for extra certs');
                }
                file_put_contents($tempExtraCerts, $extraCerts);
                $extraCerts = $tempExtraCerts;
            }

            $flags = PKCS7_BINARY | PKCS7_DETACHED;

            $result = openssl_pkcs7_sign(
                $tempData,
                $tempSig,
                $certContent,
                $privateKey,
                [],
                $flags,
                $extraCerts,
            );

            if ($result === false) {
                throw new SignatureException(
                    'OpenSSL PKCS#7 signing failed: ' . openssl_error_string()
                );
            }

            // Read the signed data
            $signedData = file_get_contents($tempSig);
            if ($signedData === false) {
                throw new SignatureException('Cannot read signed data');
            }

            // Extract the PKCS#7 DER signature from S/MIME format
            $dataLength = strlen($data);
            $signedContent = substr($signedData, $dataLength);

            // Find the base64 encoded signature
            $eofPos = strpos($signedContent, "%%EOF\n\n------");
            if ($eofPos === false) {
                // Alternative: extract from S/MIME format
                $parts = explode("\n\n", $signedContent);
                $b64Signature = '';
                foreach ($parts as $part) {
                    $trimmed = trim($part);
                    if (!empty($trimmed) && !str_contains($trimmed, ':') && !str_contains($trimmed, '------')) {
                        $b64Signature = $trimmed;
                        break;
                    }
                }
            } else {
                $afterEof = substr($signedContent, $eofPos + 13);
                $parts = explode("\n\n", $afterEof);
                $b64Signature = trim($parts[1] ?? '');
            }

            // Clean up base64 string
            $b64Signature = preg_replace('/\s+/', '', $b64Signature);
            $derSignature = base64_decode($b64Signature, true);

            if ($derSignature === false) {
                throw new SignatureException('Failed to decode PKCS#7 signature');
            }

            // Apply TSA timestamp if configured
            if ($signature->timestampAuthority !== null) {
                $derSignature = $this->applyTimestamp($derSignature, $signature->timestampAuthority);
            }

            // Convert to hex
            $hexSignature = bin2hex($derSignature);

            if (strlen($hexSignature) > $this->maxSignatureLength) {
                throw new SignatureException(
                    sprintf(
                        'Signature too large (%d bytes). Increase maxSignatureLength (currently %d).',
                        strlen($hexSignature),
                        $this->maxSignatureLength,
                    )
                );
            }

            return $hexSignature;
        } finally {
            // Clean up temp files
            @unlink($tempData);
            @unlink($tempSig);
            if (isset($tempExtraCerts)) {
                @unlink($tempExtraCerts);
            }
        }
    }

    /**
     * Apply TSA timestamp to the signature.
     */
    private function applyTimestamp(string $derSignature, \LMoreli\LaravelPDF\Support\TimestampAuthority $tsa): string
    {
        $digest = hash('sha256', $derSignature, true);
        $timestampToken = $tsa->requestTimestamp($digest);

        if ($timestampToken === null) {
            // TSA failed - return unsigned timestamp
            return $derSignature;
        }

        // TODO: Embed the timestamp token into the PKCS#7 structure
        // For now, return as-is (the timestamp is optional)
        return $derSignature;
    }

    /**
     * Escape a string for use in PDF.
     */
    private function pdfEscape(string $str): string
    {
        return str_replace(
            ['\\', '(', ')', "\r"],
            ['\\\\', '\\(', '\\)', '\\r'],
            $str
        );
    }
}
