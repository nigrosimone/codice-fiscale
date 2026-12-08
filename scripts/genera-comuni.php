<?php
declare(strict_types = 1);

/**
 * Scarica da ANPR comuni (anche soppressi) e stati esteri e scrive un file PHP
 * nella cartella indicata comuni.php, con l'array codice catastale => [denominazione,
 * provincia, attivo], e comuni.txt, una voce per riga per l'elenco della pagina.
 * Usato dal deploy: php scripts/genera-comuni.php deploy
 */

const URL_COMUNI = 'https://www.anagrafenazionale.interno.it/wp-content/uploads/ANPR_archivio_comuni.csv';
const URL_STATI = 'https://www.anagrafenazionale.interno.it/wp-content/uploads/tabella_2_statiesteri.xlsx';

function scarica(string $url): string
{
    $dati = @\file_get_contents($url);
    if ($dati === false || $dati === '') {
        throw new \RuntimeException("Download fallito: $url");
    }

    return $dati;
}

/**
 * Comuni: per ogni codice la denominazione piu' recente
 */
function leggiComuni(string $csv): array
{
    $righe = \array_map('str_getcsv', \preg_split('/\r?\n/', \trim($csv)));
    $intestazione = \array_flip(\array_shift($righe));

    $comuni = [];
    $inizio = [];
    foreach ($righe as $riga) {
        $codice = $riga[$intestazione['CODCATASTALE']];
        $attivo = $riga[$intestazione['DATACESSAZIONE']] === '9999-12-31';
        $data = $riga[$intestazione['DATAISTITUZIONE']];
        if (!isset($comuni[$codice]) || $data > $inizio[$codice]) {
            $inizio[$codice] = $data;
            $comuni[$codice] = [
                $riga[$intestazione['DENOMINAZIONE_IT']],
                $riga[$intestazione['SIGLAPROVINCIA']],
                $attivo || ($comuni[$codice][2] ?? false),
            ];
        } elseif ($attivo) {
            $comuni[$codice][2] = true;
        }
    }

    return $comuni;
}

/**
 * Stati esteri: legge il primo foglio dell'xlsx senza librerie esterne
 */
function leggiStati(string $xlsx): array
{
    $file = \tempnam(\sys_get_temp_dir(), 'stati');
    \file_put_contents($file, $xlsx);
    $zip = new \ZipArchive();
    if ($zip->open($file) !== true) {
        throw new \RuntimeException('xlsx degli stati non leggibile');
    }

    $testi = [];
    $condivise = \simplexml_load_string((string) $zip->getFromName('xl/sharedStrings.xml'));
    foreach ($condivise->si as $si) {
        $testi[] = \implode('', \array_map('strval', $si->xpath('.//*[local-name()="t"]')));
    }
    $foglio = \simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
    $zip->close();
    \unlink($file);

    $tabella = [];
    foreach ($foglio->sheetData->row as $row) {
        $riga = [];
        foreach ($row->c as $c) {
            $valore = (string) $c->v;
            if ((string) $c['t'] === 's') {
                $valore = $testi[(int) $valore];
            }
            $riga[\preg_replace('/\d+/', '', (string) $c['r'])] = $valore;
        }
        $tabella[] = $riga;
    }

    $colonne = \array_flip(\array_shift($tabella));
    $stati = [];
    foreach ($tabella as $riga) {
        $codice = $riga[$colonne['CODAT']] ?? '';
        if (\preg_match('/^Z\d{3}$/', $codice)) {
            $stati[$codice] = [$riga[$colonne['DENOMINAZIONE']], '', true];
        }
    }

    return $stati;
}

try {
    $comuni = leggiComuni(scarica(URL_COMUNI));
    $stati = leggiStati(scarica(URL_STATI));
} catch (\Throwable $ex) {
    \fwrite(STDERR, $ex->getMessage() . "\n");
    exit(1);
}

$attivi = \count(\array_filter($comuni, function (array $c): bool {
    return $c[2];
}));

// Controlli minimi: meglio fermare il deploy che pubblicare un elenco rotto
if ($attivi < 7000 || \count($comuni) < 9000 || \count($stati) < 150
    || ($comuni['H501'][0] ?? '') !== 'ROMA' || ($stati['Z133'][0] ?? '') !== 'SVIZZERA') {
    \fwrite(STDERR, "Elenco non plausibile: $attivi comuni attivi, " . \count($comuni) . ' comuni, '
        . \count($stati) . " stati\n");
    exit(1);
}

$elenco = $comuni + $stati;
\ksort($elenco);
$php = "<?php\n// Generato da scripts/genera-comuni.php, fonte ANPR\nreturn [\n";
$voci = [];
foreach ($elenco as $codice => [$nome, $provincia, $attivo]) {
    $php .= \var_export($codice, true) . '=>[' . \var_export($nome, true) . ',' . \var_export($provincia, true)
        . ',' . ($attivo ? 'true' : 'false') . "],\n";
    // Stesso formato di nomeComune() in web/app.php, piu' il codice in fondo
    $dettagli = \array_filter([$provincia, $attivo ? '' : 'soppresso']);
    $voci[] = $nome . ($dettagli ? ' (' . \implode(', ', $dettagli) . ')' : '') . ' ' . $codice;
}
\sort($voci);
\file_put_contents($argv[1] . '/comuni.php', $php . "];\n");
\file_put_contents($argv[1] . '/comuni.txt', \implode("\n", $voci) . "\n");

echo \count($comuni) . " comuni ($attivi attivi), " . \count($stati) . " stati esteri\n";
