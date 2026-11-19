<?php

/**
 * Liest Wiki-Seiten über die ILIAS-Legacy-API (ilObjWiki, ilWikiPage) als COPage-XML.
 *
 * Verwendet nur Methoden, die in ILIAS 9, 10 und 11 gleich vorhanden sind. Der Text
 * wird bewusst nicht hier erzeugt: Der Scormer wandelt das XML selbst um.
 *
 * Fehler werden als RuntimeException mit HTTP-Code geworfen:
 * 400 (kein Wiki), 403 (kein Leserecht), 404 (nicht gefunden).
 * Jede andere Exception bedeutet, dass die Legacy-API nicht wie erwartet antwortet.
 */
class ilScormerWikiContentReader
{
    public const DEFAULT_MAX_PAGES = 50;
    public const MAX_PAGES_LIMIT = 200;

    /** Summe aller gelieferten XML-Stücke in Bytes. */
    public const MAX_XML_BYTES = 2000000;

    /**
     * @return array{
     *     wiki: array{obj_id: int, title: string, start_page: string, introduction: string},
     *     pages: list<array{page_id: int, title: string, updated_at: string, xml: string}>,
     *     truncated: bool
     * }
     */
    public function read(int $refId, int $maxPages = self::DEFAULT_MAX_PAGES, int $maxXmlBytes = self::MAX_XML_BYTES): array
    {
        global $DIC;

        if ($refId <= 0) {
            throw new \RuntimeException('Ungültige wiki_ref_id', 400);
        }

        $maxPages = max(1, min(self::MAX_PAGES_LIMIT, $maxPages));
        $maxXmlBytes = max(1, $maxXmlBytes);

        $objId = (int) ilObject::_lookupObjId($refId);
        if ($objId <= 0) {
            throw new \RuntimeException('Wiki nicht gefunden', 404);
        }
        if (ilObject::_lookupType($objId, false) !== 'wiki') {
            throw new \RuntimeException('Objekt ist kein Wiki', 400);
        }
        if (!$DIC->access()->checkAccess('read', '', $refId)) {
            throw new \RuntimeException('Kein Zugriff', 403);
        }

        $wiki = new ilObjWiki($refId, true);
        $startPage = (string) $wiki->getStartPage();

        $pageInfos = ilWikiPage::getAllWikiPages($objId);
        $ordered = $this->orderStartPageFirst($pageInfos, $objId, $startPage);

        $pages = [];
        $totalBytes = 0;
        $truncated = false;

        foreach ($ordered as $pageId => $info) {
            if (count($pages) >= $maxPages) {
                $truncated = true;
                break;
            }

            $xml = $this->readPageXml((int) $pageId);
            if ($xml === null) {
                continue;
            }

            if ($totalBytes + strlen($xml) > $maxXmlBytes) {
                $truncated = true;
                break;
            }
            $totalBytes += strlen($xml);

            $pages[] = [
                'page_id' => (int) $pageId,
                'title' => (string) ($info['title'] ?? ''),
                'updated_at' => (string) ($info['date'] ?? ''),
                'xml' => $xml,
            ];
        }

        return [
            'wiki' => [
                'obj_id' => $objId,
                'title' => (string) $wiki->getTitle(),
                'start_page' => $startPage,
                'introduction' => (string) $wiki->getIntroduction(),
            ],
            'pages' => $pages,
            'truncated' => $truncated,
        ];
    }

    /**
     * @param array<int|string, array<string, mixed>> $pageInfos
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function orderStartPageFirst(array $pageInfos, int $objId, string $startPage): array
    {
        if ($startPage === '') {
            return $pageInfos;
        }

        $startId = ilWikiPage::getPageIdForTitle($objId, $startPage);
        if ($startId === null || !isset($pageInfos[$startId])) {
            return $pageInfos;
        }

        return [$startId => $pageInfos[$startId]] + $pageInfos;
    }

    private function readPageXml(int $pageId): ?string
    {
        $page = new ilWikiPage($pageId);
        $xml = (string) $page->getXMLContent();

        return trim($xml) === '' ? null : $xml;
    }
}
