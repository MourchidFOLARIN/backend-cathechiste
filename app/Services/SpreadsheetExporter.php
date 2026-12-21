<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class SpreadsheetExporter
{
    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     */
    public function xlsx(array $headers, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'catechese-xlsx-');

        if ($path === false) {
            abort(500, 'Impossible de créer le fichier Excel temporaire.');
        }

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        $contents = (string) file_get_contents($path);
        unlink($path);

        return $contents;
    }
}
