<?php

namespace App\Utils;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;

class FileImporter
{
    /**
     * Supported file extensions
     */
    public static function getSupportedExtensions(): array
    {
        return ['csv', 'xls', 'xlsx', 'pubmed', 'nbib', 'ris', 'bib', 'xml', 'ciw', 'docx', 'enw'];
    }

    /**
     * Parse file and extract articles data
     */
    public static function parseFile(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        // For .txt files, detect format by content
        if ($extension === 'txt') {
            return self::detectAndParseTxtFormat($file);
        }

        return match ($extension) {
            'csv' => self::parseCSV($file),
            'xls', 'xlsx' => self::parseExcel($file),
            'pubmed' => self::parsePubmed($file),
            'nbib' => self::parseNBIB($file),
            'ris' => self::parseRIS($file),
            'bib' => self::parseBIB($file),
            'xml' => self::parseXML($file),
            'ciw' => self::parseWOS($file),
            'docx' => self::parseDOCX($file),
            'enw' => self::parseENW($file),
            default => throw new \Exception("Unsupported file format: $extension"),
        };
    }

    /**
     * Detect and parse .txt files (could be PubMed, NBIB, or Web of Science format)
     */
    private static function detectAndParseTxtFormat(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());

        // Check if it's a Web of Science tagged export (FN/VR file header, or PT + AU/TI tags with no dash)
        if (preg_match('/^FN\s/m', $content) || preg_match('/^VR\s+[\d.]+/m', $content)
            || (preg_match('/^PT\s+[A-Z]\s*$/m', $content) && preg_match('/^AU\s+\S/m', $content) && preg_match('/^TI\s+\S/m', $content))) {
            return self::parseWOSContent($content);
        }

        // Check if it's RIS format (entry-type "TY  - ..." tag is RIS-specific; must be checked
        // before the generic TI-/AU- check below, since RIS also uses dash-tagged TI/AU lines)
        if (preg_match('/^TY\s*-/m', $content)) {
            return self::parseRISContent($content);
        }

        // Check if it's NBIB/PubMed flat MEDLINE format (has PMID-, TI -, or AU - patterns)
        if (preg_match('/^PMID-/m', $content) || preg_match('/^TI\s*-/m', $content) || preg_match('/^AU\s*-/m', $content)) {
            return self::parseNBIBContent($content);
        }

        // Check if it's a PubMed "Summary" text export: numbered citations like
        // "1: Author A, Author B. Title of the article. Year details... PMID: 12345."
        if (preg_match('/^\d+[:.]\s+\S/m', $content) && preg_match('/PMID:\s*\d+/i', $content)) {
            return self::parseSummaryContent($content);
        }

        // Check if it's a list of PMIDs (one per line, just numbers)
        $lines = array_filter(array_map('trim', explode("\n", $content)));
        if (!empty($lines) && count($lines) > 0) {
            $allNumeric = true;
            foreach ($lines as $line) {
                if (!is_numeric($line)) {
                    $allNumeric = false;
                    break;
                }
            }
            if ($allNumeric) {
                // It's a list of PMIDs - return empty array as we can't fetch from PubMed
                return [];
            }
        }

        // Default to PubMed format
        return self::parsePubmedContent($content);
    }

    /**
     * Parse a PubMed "Summary (text)" export: numbered, free-text citations, e.g.:
     *   1: Author A, Author B. Title of the article. 2005 Jan 21 [updated 2025 Dec 4].
     *      In: Editor list, editors. Book Name [Internet]. City: Publisher; 1993-2026.
     *      PMID: 20301408.
     * Records are separated by blank lines. There is no tagged structure, so fields
     * are pulled out with best-effort regexes rather than a tag parser.
     */
    private static function parseSummaryContent(string $content): array
    {
        $articles = [];
        $blocks = preg_split('/\n\s*\n/', trim($content));

        foreach ($blocks as $block) {
            // Strip any embedded HTML markup (e.g. "GeneReviews<sup>&#174;</sup>") and
            // collapse wrapped lines into a single line
            $block = html_entity_decode(strip_tags($block), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $line = trim(preg_replace('/\s+/', ' ', $block));

            if (!preg_match('/^\d+[:.]\s*(.*)$/', $line, $m)) {
                continue;
            }
            $body = $m[1];

            $article = [
                'title' => null, 'authors' => null, 'abstract' => null,
                'url' => null, 'journal' => null, 'year' => null,
            ];

            $tail = $body;

            // Authors: leading segment up to the first ". "
            if (preg_match('/^(.*?)\.\s+(.*)$/', $body, $m1)) {
                $article['authors'] = trim($m1[1]);
                $rest = $m1[2];

                // Title: next segment up to the following ". "
                if (preg_match('/^(.*?)\.\s+(.*)$/', $rest, $m2)) {
                    $article['title'] = trim($m2[1]);
                    $tail = $m2[2];
                } else {
                    $article['title'] = trim($rest);
                    $tail = '';
                }
            }

            if (preg_match('/PMID:\s*(\d+)/i', $line, $m3)) {
                $article['url'] = 'https://pubmed.ncbi.nlm.nih.gov/' . $m3[1] . '/';
            }

            // Book/journal name: the phrase immediately preceding "[Internet]"
            if (preg_match('/([A-Z][\w®\s]{2,60}?)\s*\[Internet\]/', $line, $m4)) {
                $article['journal'] = trim($m4[1]);
            }

            $year = self::extractYear($tail !== '' ? $tail : $line);
            if ($year !== null) {
                $article['year'] = $year;
            }

            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse CSV file
     */
    private static function parseCSV(UploadedFile $file): array
    {
        $articles = [];
        $csvData = array_map('str_getcsv', file($file->getRealPath()));

        if (empty($csvData)) {
            return [];
        }

        $headers = array_map('trim', $csvData[0]);

        // Find column indices
        $titleIndex = self::findColumnIndex($headers, ['title', 'article title', 'study title', 'paper title', 'publication title']);
        $authorsIndex = self::findColumnIndex($headers, ['authors', 'author', 'au']);
        $abstractIndex = self::findColumnIndex($headers, ['abstract', 'ab', 'summary']);
        $urlIndex = self::findColumnIndex($headers, ['doi', 'url', 'link', 'ur', 'do']);
        $journalIndex = self::findColumnIndex($headers, ['journal', 'journal name', 'journal/book', 'source', 'source title', 'so', 'ta']);
        $yearIndex = self::findColumnIndex($headers, ['year', 'publication year', 'pub year', 'py', 'dp']);

        // Process each row (skip header)
        for ($i = 1; $i < count($csvData); $i++) {
            $row = $csvData[$i];

            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            $title = $titleIndex !== false && isset($row[$titleIndex]) ? trim($row[$titleIndex]) : '';

            $articles[] = [
                'title' => $title !== '' ? $title : "Article $i",
                'authors' => $authorsIndex !== false && isset($row[$authorsIndex]) ? trim($row[$authorsIndex]) : null,
                'abstract' => $abstractIndex !== false && isset($row[$abstractIndex]) ? trim($row[$abstractIndex]) : null,
                'url' => $urlIndex !== false && isset($row[$urlIndex]) ? trim($row[$urlIndex]) : null,
                'journal' => $journalIndex !== false && isset($row[$journalIndex]) ? trim($row[$journalIndex]) : null,
                'year' => self::extractYear($yearIndex !== false && isset($row[$yearIndex]) ? $row[$yearIndex] : null),
            ];
        }

        return $articles;
    }

    /**
     * Parse Excel file (XLS/XLSX)
     */
    private static function parseExcel(UploadedFile $file): array
    {
        $articles = [];

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            if (empty($rows)) {
                return [];
            }

            $headers = array_map('trim', $rows[0]);

            // Find column indices
            $titleIndex = self::findColumnIndex($headers, ['title', 'article title', 'study title', 'paper title', 'publication title']);
            $authorsIndex = self::findColumnIndex($headers, ['authors', 'author', 'au']);
            $abstractIndex = self::findColumnIndex($headers, ['abstract', 'ab', 'summary']);
            $urlIndex = self::findColumnIndex($headers, ['url', 'doi', 'link', 'ur', 'do']);
            $journalIndex = self::findColumnIndex($headers, ['journal', 'journal name', 'journal/book', 'source', 'source title', 'so', 'ta']);
            $yearIndex = self::findColumnIndex($headers, ['year', 'publication year', 'pub year', 'py', 'dp']);

            // Process each row (skip header)
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                $title = $titleIndex !== false && isset($row[$titleIndex]) ? trim((string) $row[$titleIndex]) : '';

                $articles[] = [
                    'title' => $title !== '' ? $title : "Article $i",
                    'authors' => $authorsIndex !== false && isset($row[$authorsIndex]) ? trim((string) $row[$authorsIndex]) : null,
                    'abstract' => $abstractIndex !== false && isset($row[$abstractIndex]) ? trim((string) $row[$abstractIndex]) : null,
                    'url' => $urlIndex !== false && isset($row[$urlIndex]) ? trim((string) $row[$urlIndex]) : null,
                    'journal' => $journalIndex !== false && isset($row[$journalIndex]) ? trim((string) $row[$journalIndex]) : null,
                    'year' => self::extractYear($yearIndex !== false && isset($row[$yearIndex]) ? $row[$yearIndex] : null),
                ];
            }
        } catch (\Exception $e) {
            throw new \Exception("Failed to parse Excel file: " . $e->getMessage());
        }

        return $articles;
    }

    /**
     * Parse PubMed format file
     */
    private static function parsePubmed(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        return self::parsePubmedContent($content);
    }

    /**
     * Parse PubMed format content
     */
    private static function parsePubmedContent(string $content): array
    {
        $articles = [];
        $records = preg_split('/\n(?=PMID-)/', $content);

        foreach ($records as $record) {
            if (empty(trim($record))) {
                continue;
            }

            $article = self::parsePubmedRecord($record);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse individual PubMed record
     */
    private static function parsePubmedRecord(string $record): array
    {
        $article = [
            'title' => null,
            'authors' => null,
            'abstract' => null,
            'url' => null,
            'journal' => null,
            'year' => null,
        ];

        $lines = explode("\n", $record);
        $currentField = null;
        $currentValue = '';

        foreach ($lines as $line) {
            if (preg_match('/^([A-Z]+)\s*-\s*(.*)/', $line, $matches)) {
                // Save previous field
                if ($currentField) {
                    $article[$currentField] = trim($currentValue);
                }

                $currentField = strtolower($matches[1]);
                $currentValue = $matches[2];
            } else {
                $currentValue .= ' ' . $line;
            }
        }

        // Save last field
        if ($currentField) {
            $article[$currentField] = trim($currentValue);
        }

        // Map PubMed fields to standard fields
        $article['title'] = $article['ti'] ?? $article['title'] ?? null;
        $article['authors'] = $article['au'] ?? $article['authors'] ?? null;
        $article['abstract'] = $article['ab'] ?? $article['abstract'] ?? null;
        $article['url'] = $article['pii'] ?? $article['url'] ?? null;
        $article['journal'] = $article['jt'] ?? $article['ta'] ?? null;
        $article['year'] = self::extractYear($article['dp'] ?? null);

        return $article;
    }

    /**
     * Parse NBIB format file
     */
    private static function parseNBIB(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        return self::parseNBIBContent($content);
    }

    /**
     * Parse NBIB format content
     */
    private static function parseNBIBContent(string $content): array
    {
        $articles = [];
        $records = preg_split('/\n(?=PMID-)/', $content);

        foreach ($records as $record) {
            if (empty(trim($record))) {
                continue;
            }

            $article = self::parseNBIBRecord($record);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse individual NBIB record
     */
    private static function parseNBIBRecord(string $record): array
    {
        $article = [
            'title' => null,
            'authors' => null,
            'abstract' => null,
            'url' => null,
            'journal' => null,
            'year' => null,
        ];

        $lines = explode("\n", $record);
        $currentTag = null;
        $currentValue = '';

        foreach ($lines as $line) {
            // New tag line: "TI  - value" or "TI - value"
            if (preg_match('/^([A-Z]{2,4})\s*-\s*(.*)/', $line, $matches)) {
                // Save previous accumulated field
                if ($currentTag !== null) {
                    self::applyNBIBField($article, $currentTag, trim($currentValue));
                }
                $currentTag = $matches[1];
                $currentValue = $matches[2];
            } elseif ($currentTag !== null && (str_starts_with($line, '      ') || str_starts_with($line, "\t"))) {
                // Continuation line (indented) — append to current field
                $currentValue .= ' ' . trim($line);
            } else {
                // Non-continuation, non-tag line — save current and reset
                if ($currentTag !== null) {
                    self::applyNBIBField($article, $currentTag, trim($currentValue));
                    $currentTag = null;
                    $currentValue = '';
                }
            }
        }

        // Save last accumulated field
        if ($currentTag !== null) {
            self::applyNBIBField($article, $currentTag, trim($currentValue));
        }

        return $article;
    }

    /**
     * Apply a parsed NBIB tag/value to the article array.
     */
    private static function applyNBIBField(array &$article, string $tag, string $value): void
    {
        switch ($tag) {
            case 'TI':
                $article['title'] = $value;
                break;
            case 'AU':
            case 'FAU':
                $article['authors'] = ($article['authors'] ? $article['authors'] . '; ' : '') . $value;
                break;
            case 'AB':
                $article['abstract'] = $value;
                break;
            case 'DOI':
            case 'LID':
                // LID may look like "10.1234/xxx [doi]" or "10.1234/xxx (doi)" — strip the suffix
                $doi = preg_replace('/\s*[\[\(]doi[\]\)]\s*$/i', '', $value);
                $doi = trim($doi);
                if (!empty($doi)) {
                    $article['url'] = $doi;
                }
                break;
            case 'AID':
                // AID can also carry DOI: "10.xxx/yyy [doi]" or "10.xxx/yyy (doi)"
                if (preg_match('/[\[\(]doi[\]\)]\s*$/i', $value) && empty($article['url'])) {
                    $doi = trim(preg_replace('/\s*[\[\(]doi[\]\)]\s*$/i', '', $value));
                    if (!empty($doi)) {
                        $article['url'] = $doi;
                    }
                }
                break;
            case 'JT':
                $article['journal'] = $value;
                break;
            case 'TA':
            case 'BTI':
                if (empty($article['journal'])) {
                    $article['journal'] = $value;
                }
                break;
            case 'DP':
                $year = self::extractYear($value);
                if ($year !== null) {
                    $article['year'] = $year;
                }
                break;
        }
    }

    /**
     * Parse RIS format file
     */
    private static function parseRIS(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        return self::parseRISContent($content);
    }

    /**
     * Parse RIS format content. Records are split on the "TY  - " start-of-record marker
     * rather than the "ER" end marker, since the end marker is itself written as a tag line
     * ("ER  - ") whose trailing dash makes a simple end-of-line match unreliable.
     */
    private static function parseRISContent(string $content): array
    {
        $articles = [];
        $records = preg_split('/\n(?=TY\s*-)/', $content);

        foreach ($records as $record) {
            if (empty(trim($record))) {
                continue;
            }

            $article = self::parseRISRecord($record);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse individual RIS record
     */
    private static function parseRISRecord(string $record): array
    {
        $article = [
            'title' => null,
            'authors' => null,
            'abstract' => null,
            'url' => null,
            'journal' => null,
            'year' => null,
        ];

        $lines = explode("\n", $record);

        foreach ($lines as $line) {
            if (preg_match('/^TI\s*-\s*(.*)/', $line, $matches)) {
                $article['title'] = trim($matches[1]);
            } elseif (preg_match('/^AU\s*-\s*(.*)/', $line, $matches)) {
                $article['authors'] = ($article['authors'] ? $article['authors'] . '; ' : '') . trim($matches[1]);
            } elseif (preg_match('/^AB\s*-\s*(.*)/', $line, $matches)) {
                $article['abstract'] = trim($matches[1]);
            } elseif (preg_match('/^(DO|UR)\s*-\s*(.*)/', $line, $matches)) {
                $article['url'] = trim($matches[2]);
            } elseif (preg_match('/^(JO|JF|JA|T2|PB)\s*-\s*(.*)/', $line, $matches)) {
                if (empty($article['journal'])) {
                    $article['journal'] = trim($matches[2]);
                }
            } elseif (preg_match('/^(PY|Y1)\s*-\s*(.*)/', $line, $matches)) {
                $year = self::extractYear($matches[2]);
                if ($year !== null) {
                    $article['year'] = $year;
                }
            }
        }

        return $article;
    }

    /**
     * Parse BIB format file (BibTeX)
     */
    private static function parseBIB(UploadedFile $file): array
    {
        $articles = [];
        $content = file_get_contents($file->getRealPath());

        foreach (self::splitBibEntries($content) as $entry) {
            $article = self::parseBIBEntry($entry);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Split BibTeX source into individual entry bodies, tracking brace depth so that
     * nested braces inside field values (e.g. "title = {Article {Title}}") don't
     * truncate the entry early — unlike a naive "[^}]+" regex would.
     */
    private static function splitBibEntries(string $content): array
    {
        $entries = [];
        $length = strlen($content);
        $i = 0;

        while ($i < $length) {
            if ($content[$i] === '@' && preg_match('/\G@\w+\s*\{/', $content, $matches, 0, $i)) {
                $start = $i + strlen($matches[0]);
                $depth = 1;
                $j = $start;

                while ($j < $length && $depth > 0) {
                    if ($content[$j] === '{') {
                        $depth++;
                    } elseif ($content[$j] === '}') {
                        $depth--;
                    }
                    $j++;
                }

                $entries[] = substr($content, $start, max(0, $j - $start - 1));
                $i = $j;
            } else {
                $i++;
            }
        }

        return $entries;
    }

    /**
     * Parse individual BibTeX entry
     */
    private static function parseBIBEntry(string $entry): array
    {
        $article = [
            'title' => null,
            'authors' => null,
            'abstract' => null,
            'url' => null,
            'journal' => null,
            'year' => null,
        ];

        if (preg_match('/title\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['title'] = trim($matches[1]);
        }
        if (preg_match('/author\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['authors'] = trim($matches[1]);
        }
        if (preg_match('/abstract\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['abstract'] = trim($matches[1]);
        }
        if (preg_match('/url\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['url'] = trim($matches[1]);
        } elseif (preg_match('/doi\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['url'] = trim($matches[1]);
        }
        if (preg_match('/journal\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['journal'] = trim($matches[1]);
        } elseif (preg_match('/booktitle\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['journal'] = trim($matches[1]);
        } elseif (preg_match('/publisher\s*=\s*["{]([^"}]+)["}]/i', $entry, $matches)) {
            $article['journal'] = trim($matches[1]);
        }
        if (preg_match('/year\s*=\s*["{]?(\d{4})["}]?/i', $entry, $matches)) {
            $article['year'] = (int) $matches[1];
        }

        return $article;
    }

    /**
     * Parse Web of Science plain-text tagged export (.ciw, or .txt content-sniffed as WoS)
     */
    private static function parseWOS(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        return self::parseWOSContent($content);
    }

    /**
     * Parse Web of Science tagged content. Records start at a "PT " (publication type) tag
     * and are separated from the next record by another "PT " line or an "ER" end marker.
     */
    private static function parseWOSContent(string $content): array
    {
        $articles = [];
        $records = preg_split('/\n(?=PT\s)/', $content);

        foreach ($records as $record) {
            if (empty(trim($record))) {
                continue;
            }

            $article = self::parseWOSRecord($record);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse an individual Web of Science tagged record.
     * Tags are two characters followed by a space (e.g. "TI Article Title"), and
     * multi-line values (e.g. multiple authors) continue on lines indented with spaces.
     */
    private static function parseWOSRecord(string $record): array
    {
        $article = [
            'title' => null,
            'authors' => null,
            'abstract' => null,
            'url' => null,
            'journal' => null,
            'year' => null,
        ];

        $lines = explode("\n", $record);
        $currentTag = null;
        $currentValue = '';

        foreach ($lines as $line) {
            if (preg_match('/^([A-Z][A-Z0-9])(?:\s(.*))?$/', $line, $matches)) {
                if ($currentTag !== null) {
                    self::applyWOSField($article, $currentTag, trim($currentValue));
                }
                $currentTag = $matches[1];
                $currentValue = $matches[2] ?? '';
            } elseif ($currentTag !== null && preg_match('/^\s{2,}\S/', $line)) {
                // Continuation line (indented, no tag) — e.g. additional authors
                $currentValue .= '; ' . trim($line);
            } elseif ($currentTag !== null && trim($line) === '') {
                self::applyWOSField($article, $currentTag, trim($currentValue));
                $currentTag = null;
                $currentValue = '';
            }
        }

        if ($currentTag !== null) {
            self::applyWOSField($article, $currentTag, trim($currentValue));
        }

        return $article;
    }

    /**
     * Apply a parsed Web of Science tag/value to the article array.
     */
    private static function applyWOSField(array &$article, string $tag, string $value): void
    {
        if ($value === '') {
            return;
        }

        switch ($tag) {
            case 'TI':
                $article['title'] = $value;
                break;
            case 'AU':
                $article['authors'] = ($article['authors'] ? $article['authors'] . '; ' : '') . $value;
                break;
            case 'AB':
                $article['abstract'] = $value;
                break;
            case 'SO':
                if (empty($article['journal'])) {
                    $article['journal'] = $value;
                }
                break;
            case 'DI':
                $article['url'] = $value;
                break;
            case 'PY':
                $year = self::extractYear($value);
                if ($year !== null) {
                    $article['year'] = $year;
                }
                break;
        }
    }

    /**
     * Parse XML format file
     */
    private static function parseXML(UploadedFile $file): array
    {
        $articles = [];

        try {
            libxml_use_internal_errors(true);
            $xml = simplexml_load_file($file->getRealPath());

            if ($xml === false) {
                throw new \Exception('Invalid or malformed XML file');
            }

            // Real PubMed export: <PubmedArticleSet><PubmedArticle>...</PubmedArticle></PubmedArticleSet>
            // or the "book article" variant: <PubmedArticleSet><PubmedBookArticle>...
            if ($xml->getName() === 'PubmedArticleSet' || isset($xml->PubmedArticle) || isset($xml->PubmedBookArticle)) {
                foreach ($xml->PubmedArticle as $pubmedArticle) {
                    $article = self::parsePubmedXMLArticle($pubmedArticle);
                    if (!empty($article['title'])) {
                        $articles[] = $article;
                    }
                }

                foreach ($xml->PubmedBookArticle as $bookArticle) {
                    $article = self::parsePubmedBookXMLArticle($bookArticle);
                    if (!empty($article['title'])) {
                        $articles[] = $article;
                    }
                }

                return $articles;
            }

            // Generic/fallback structures used by other reference-export tools
            $records = $xml->record ?? $xml->article ?? $xml->item ?? $xml->entry ?? [];

            foreach ($records as $record) {
                $article = [
                    'title' => (string) ($record->title ?? $record->Title ?? ''),
                    'authors' => (string) ($record->authors ?? $record->author ?? $record->Authors ?? ''),
                    'abstract' => (string) ($record->abstract ?? $record->Abstract ?? ''),
                    'url' => (string) ($record->url ?? $record->URL ?? $record->doi ?? ''),
                    'journal' => (string) ($record->journal ?? $record->Journal ?? ''),
                    'year' => self::extractYear((string) ($record->year ?? $record->Year ?? '')),
                ];

                if (!empty($article['title'])) {
                    $articles[] = $article;
                }
            }
        } catch (\Exception $e) {
            throw new \Exception("Failed to parse XML file: " . $e->getMessage());
        }

        return $articles;
    }

    /**
     * Parse a single <PubmedArticle> node from a real PubMed XML export.
     */
    private static function parsePubmedXMLArticle(\SimpleXMLElement $pubmedArticle): array
    {
        $citation = $pubmedArticle->MedlineCitation ?? null;
        $articleNode = $citation->Article ?? null;

        $title = $articleNode ? trim((string) $articleNode->ArticleTitle) : '';

        $abstractParts = [];
        if ($articleNode && isset($articleNode->Abstract->AbstractText)) {
            foreach ($articleNode->Abstract->AbstractText as $part) {
                $text = trim((string) $part);
                if ($text !== '') {
                    $abstractParts[] = $text;
                }
            }
        }

        // AuthorList is nested inside <Article> per the official PubMed DTD, but some
        // exports place it as a sibling of <Article> directly under <MedlineCitation> —
        // check both locations.
        $authorList = null;
        if ($articleNode && isset($articleNode->AuthorList->Author)) {
            $authorList = $articleNode->AuthorList;
        } elseif ($citation && isset($citation->AuthorList->Author)) {
            $authorList = $citation->AuthorList;
        }

        $authors = [];
        if ($authorList !== null) {
            foreach ($authorList->Author as $author) {
                $name = trim(trim((string) ($author->ForeName ?? '')) . ' ' . trim((string) ($author->LastName ?? '')));
                if ($name === '' && isset($author->CollectiveName)) {
                    $name = trim((string) $author->CollectiveName);
                }
                if ($name !== '') {
                    $authors[] = $name;
                }
            }
        }

        $journal = $articleNode ? trim((string) ($articleNode->Journal->Title ?? '')) : '';

        $year = null;
        if ($articleNode) {
            $pubYear = (string) ($articleNode->Journal->JournalIssue->PubDate->Year ?? '');
            $year = self::extractYear($pubYear !== '' ? $pubYear : (string) ($articleNode->ArticleDate->Year ?? ''));
        }

        $doi = null;
        if (isset($pubmedArticle->PubmedData->ArticleIdList->ArticleId)) {
            foreach ($pubmedArticle->PubmedData->ArticleIdList->ArticleId as $id) {
                if ((string) ($id['IdType'] ?? '') === 'doi') {
                    $doi = trim((string) $id);
                    break;
                }
            }
        }

        return [
            'title' => $title !== '' ? $title : null,
            'authors' => !empty($authors) ? implode('; ', $authors) : null,
            'abstract' => !empty($abstractParts) ? implode(' ', $abstractParts) : null,
            'url' => $doi,
            'journal' => $journal !== '' ? $journal : null,
            'year' => $year,
        ];
    }

    /**
     * Parse a single <PubmedBookArticle> node (PubMed's book/StatPearls/GeneReviews
     * XML export variant, distinct from the <PubmedArticle> journal-article schema).
     */
    private static function parsePubmedBookXMLArticle(\SimpleXMLElement $bookArticle): array
    {
        $doc = $bookArticle->BookDocument ?? null;
        $book = $doc->Book ?? null;

        $title = $doc ? trim((string) $doc->ArticleTitle) : '';
        if ($title === '' && $book) {
            $title = trim((string) $book->BookTitle);
        }

        $abstractParts = [];
        if ($doc && isset($doc->Abstract->AbstractText)) {
            foreach ($doc->Abstract->AbstractText as $part) {
                $text = trim((string) $part);
                if ($text !== '') {
                    $abstractParts[] = $text;
                }
            }
        }

        $authors = [];
        if ($book && isset($book->AuthorList->Author)) {
            foreach ($book->AuthorList->Author as $author) {
                $name = trim(trim((string) ($author->ForeName ?? $author->Initials ?? '')) . ' ' . trim((string) ($author->LastName ?? '')));
                if ($name === '' && isset($author->CollectiveName)) {
                    $name = trim((string) $author->CollectiveName);
                }
                if ($name !== '') {
                    $authors[] = $name;
                }
            }
        }

        $journal = $book ? trim((string) ($book->BookTitle ?? '')) : '';

        $year = $book ? self::extractYear((string) ($book->PubDate->Year ?? '')) : null;
        if ($year === null && $doc) {
            $year = self::extractYear((string) ($doc->ContributionDate->Year ?? ''));
        }

        $pmid = $doc ? trim((string) ($doc->PMID ?? '')) : '';

        return [
            'title' => $title !== '' ? $title : null,
            'authors' => !empty($authors) ? implode('; ', $authors) : null,
            'abstract' => !empty($abstractParts) ? implode(' ', $abstractParts) : null,
            'url' => $pmid !== '' ? "https://pubmed.ncbi.nlm.nih.gov/{$pmid}/" : null,
            'journal' => $journal !== '' ? $journal : null,
            'year' => $year,
        ];
    }

    /**
     * Parse a Word (.docx) file containing labeled reference entries, e.g.:
     *   Reference 1 - Journal Article
     *   Authors: Author Name
     *   Title: Article Title
     *   Journal: Journal Name
     *   Year: 2024
     *   DOI: 10.xxxx/xxxxx
     *   Abstract: Abstract text goes here.
     */
    private static function parseDOCX(UploadedFile $file): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            throw new \Exception('Failed to open DOCX file');
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            throw new \Exception('Invalid DOCX file: missing document content');
        }

        return self::parseDOCXContent($xml);
    }

    /**
     * Parse the plain text extracted from a DOCX's word/document.xml into article records.
     */
    private static function parseDOCXContent(string $xml): array
    {
        // Turn line/paragraph breaks into real newlines before stripping tags
        $xml = preg_replace('/<w:br\s*\/?>/i', "\n", $xml);
        $xml = preg_replace('/<\/w:p>/i', "\n", $xml);
        $text = strip_tags($xml);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $lines = array_map('trim', explode("\n", $text));
        $lines = array_values(array_filter($lines, fn ($l) => $l !== ''));

        $articles = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match('/^Reference\s+\d+/i', $line)) {
                if ($current !== null && !empty($current['title'])) {
                    $articles[] = $current;
                }
                $current = [
                    'title' => null,
                    'authors' => null,
                    'abstract' => null,
                    'url' => null,
                    'journal' => null,
                    'year' => null,
                ];
                continue;
            }

            if ($current === null) {
                continue;
            }

            if (preg_match('/^Title\s*:\s*(.+)$/i', $line, $m)) {
                $current['title'] = trim($m[1]);
            } elseif (preg_match('/^Authors?\s*:\s*(.+)$/i', $line, $m)) {
                $current['authors'] = trim($m[1]);
            } elseif (preg_match('/^Abstract\s*:\s*(.+)$/i', $line, $m)) {
                $current['abstract'] = trim($m[1]);
            } elseif (preg_match('/^(?:DOI|URL|Link)\s*:\s*(.+)$/i', $line, $m)) {
                $current['url'] = trim($m[1]);
            } elseif (preg_match('/^(?:Journal|Conference|Publisher)\s*:\s*(.+)$/i', $line, $m)) {
                $current['journal'] = trim($m[1]);
            } elseif (preg_match('/^Year\s*:\s*(.+)$/i', $line, $m)) {
                $current['year'] = self::extractYear($m[1]);
            }
        }

        if ($current !== null && !empty($current['title'])) {
            $articles[] = $current;
        }

        return $articles;
    }

    /**
     * Parse an EndNote (.enw) tagged export file.
     */
    private static function parseENW(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        return self::parseENWContent($content);
    }

    /**
     * Parse EndNote tagged content. Records are separated by blank lines, and each
     * field is a "%<code> value" line (e.g. "%T Article Title"); "%A" repeats per author.
     */
    private static function parseENWContent(string $content): array
    {
        $articles = [];
        $records = preg_split('/\n\s*\n/', trim($content));

        foreach ($records as $record) {
            if (empty(trim($record))) {
                continue;
            }

            $article = self::parseENWRecord($record);
            if (!empty($article['title'])) {
                $articles[] = $article;
            }
        }

        return $articles;
    }

    /**
     * Parse an individual EndNote tagged record.
     */
    private static function parseENWRecord(string $record): array
    {
        $article = [
            'title' => null, 'authors' => null, 'abstract' => null,
            'url' => null, 'journal' => null, 'year' => null,
        ];

        $lines = explode("\n", $record);

        foreach ($lines as $line) {
            if (!preg_match('/^%([A-Za-z0-9@])\s?(.*)$/', $line, $matches)) {
                continue;
            }

            $tag = strtoupper($matches[1]);
            $value = trim($matches[2]);

            if ($value === '') {
                continue;
            }

            switch ($tag) {
                case 'T':
                    $article['title'] = $value;
                    break;
                case 'A':
                    $article['authors'] = ($article['authors'] ? $article['authors'] . '; ' : '') . $value;
                    break;
                case 'X':
                    $article['abstract'] = $value;
                    break;
                case 'U':
                    $article['url'] = $value;
                    break;
                case 'J':
                case 'B':
                    if (empty($article['journal'])) {
                        $article['journal'] = $value;
                    }
                    break;
                case 'D':
                    $year = self::extractYear($value);
                    if ($year !== null) {
                        $article['year'] = $year;
                    }
                    break;
            }
        }

        return $article;
    }

    /**
     * Find column index by possible names (case-insensitive).
     */
    private static function findColumnIndex(array $headers, array $possibleNames): bool|int
    {
        $normalizedHeaders = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);

        foreach ($possibleNames as $name) {
            $index = array_search(strtolower($name), $normalizedHeaders, true);
            if ($index !== false) {
                return $index;
            }
        }

        return false;
    }

    /**
     * Extract a 4-digit year from a free-form date/year value (e.g. "2024 Jan", "2024///").
     */
    private static function extractYear(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if (preg_match('/(\d{4})/', $value, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Generate random filename
     */
    public static function generateRandomFileName(string $originalExtension): string
    {
        $randomString = bin2hex(random_bytes(16)); // 32 character hex string
        return $randomString . '.' . $originalExtension;
    }
}
