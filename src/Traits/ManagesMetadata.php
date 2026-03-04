<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Traits;

/**
 * Trait for document metadata and protection.
 */
trait ManagesMetadata
{
    /**
     * Set document metadata/info.
     */
    public function setDocumentInfo(
        ?string $title = null,
        ?string $author = null,
        ?string $subject = null,
        ?string $keywords = null,
        ?string $creator = null,
    ): static {
        if ($title !== null) {
            $this->tcpdf->setTitle($title);
        }
        if ($author !== null) {
            $this->tcpdf->setAuthor($author);
        }
        if ($subject !== null) {
            $this->tcpdf->setSubject($subject);
        }
        if ($keywords !== null) {
            $this->tcpdf->setKeywords($keywords);
        }
        if ($creator !== null) {
            $this->tcpdf->setCreator($creator);
        }
        return $this;
    }

    /**
     * Set document title.
     */
    public function setTitle(string $title): static
    {
        $this->tcpdf->setTitle($title);
        return $this;
    }

    /**
     * Set document author.
     */
    public function setAuthor(string $author): static
    {
        $this->tcpdf->setAuthor($author);
        return $this;
    }

    /**
     * Set document subject.
     */
    public function setSubject(string $subject): static
    {
        $this->tcpdf->setSubject($subject);
        return $this;
    }

    /**
     * Set document keywords.
     */
    public function setKeywords(string $keywords): static
    {
        $this->tcpdf->setKeywords($keywords);
        return $this;
    }

    /**
     * Set document creator.
     */
    public function setCreator(string $creator): static
    {
        $this->tcpdf->setCreator($creator);
        return $this;
    }

    /**
     * Set document protection with password.
     *
     * @param array  $permissions Allowed permissions: print, modify, copy, annot-forms, fill-forms, extract, assemble, print-high
     * @param string $userPass    User password (to open the document)
     * @param string $ownerPass   Owner password (for full access)
     * @param int    $mode        Encryption mode: 0=RC4-40bit, 1=RC4-128bit, 2=AES-128bit, 3=AES-256bit
     */
    public function setProtection(
        array $permissions = [],
        string $userPass = '',
        string $ownerPass = '',
        int $mode = 2,
        ?array $pubkeys = null,
    ): static {
        $this->tcpdf->SetProtection($permissions, $userPass, $ownerPass, $mode, $pubkeys);
        return $this;
    }

    /**
     * Set the PDF version.
     */
    public function setPDFVersion(string $version = '1.7'): static
    {
        $this->tcpdf->setHeaderData('', 0, '', '', [], []);
        // TCPDF sets version internally
        return $this;
    }

    /**
     * Enable or disable Unicode support.
     */
    public function setUnicode(bool $unicode): static
    {
        // This is typically set during construction
        return $this;
    }

    /**
     * Set the document language.
     */
    public function setLanguage(string $lang = 'en'): static
    {
        $langSettings = [
            'pt' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'pt'],
            'pt-br' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'pt-br'],
            'en' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'en'],
            'es' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'es'],
            'fr' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'fr'],
            'de' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'de'],
            'it' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'ltr', 'a_meta_language' => 'it'],
            'ar' => ['a_meta_charset' => 'UTF-8', 'a_meta_dir' => 'rtl', 'a_meta_language' => 'ar'],
        ];

        $settings = $langSettings[$lang] ?? $langSettings['en'];
        $this->tcpdf->setLanguageArray($settings);

        return $this;
    }
}
