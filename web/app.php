<?php
declare(strict_types = 1);

// Online la libreria e' in lib/ accanto a questa pagina, in locale e' in ../src
$lib = \is_dir(__DIR__ . '/lib') ? __DIR__ . '/lib' : __DIR__ . '/../src';
require $lib . '/RisultatoValidazione.php';
require $lib . '/CodiceFiscale.php';

use NigroSimone\CodiceFiscale;

// Elenco ANPR generato dal deploy (scripts/genera-comuni.php): senza, la pagina funziona coi soli codici
$comuni = \is_file(__DIR__ . '/comuni.php') ? require __DIR__ . '/comuni.php' : [];

/**
 * Escape per l'HTML
 */
function e(?string $valore): string
{
    return \htmlspecialchars((string) $valore, ENT_QUOTES, 'UTF-8');
}

/**
 * Nome leggibile di un codice catastale, null se non e' nell'elenco
 */
function nomeComune(array $comuni, string $codice): ?string
{
    if (!isset($comuni[$codice])) {
        return null;
    }
    [$nome, $provincia, $attivo] = $comuni[$codice];
    $dettagli = \array_filter([$provincia, $attivo ? '' : 'soppresso']);

    return $dettagli ? $nome . ' (' . \implode(', ', $dettagli) . ')' : $nome;
}

/**
 * Codice catastale da quanto scritto nel campo: il codice in fondo, come nelle
 * voci dell'elenco ("ROMA (RM) H501"), oppure il nome di un solo comune attivo
 */
function codiceComune(array $comuni, string $valore): string
{
    if (\preg_match('/(?:^|\s)([A-Za-z]\d{3})$/', $valore, $m)) {
        return \strtoupper($m[1]);
    }
    if ($comuni === []) {
        return $valore;
    }

    $nome = \strtoupper($valore);
    $trovati = [];
    foreach ($comuni as $codice => [$denominazione, , $attivo]) {
        if ($attivo && $denominazione === $nome) {
            $trovati[] = $codice;
        }
    }
    if (\count($trovati) === 1) {
        return $trovati[0];
    }

    throw new \InvalidArgumentException($trovati === []
        ? 'Comune non trovato: sceglilo dall\'elenco o scrivi il codice catastale'
        : 'Ci sono più comuni con questo nome: sceglilo dall\'elenco');
}

/**
 * Valore di un campo del form, gia' pulito
 */
function campo(string $nome): string
{
    $valore = $_POST[$nome] ?? '';

    return \is_string($valore) ? \trim($valore) : '';
}

\header('Cache-Control: no-store');

$azione = $_SERVER['REQUEST_METHOD'] === 'POST' ? campo('azione') : '';
$verifica = null;
$calcolo = null;
$erroreCalcolo = null;

if ($azione === 'verifica' && campo('codice') !== '') {
    $codice = \strtoupper(\str_replace(' ', '', campo('codice')));
    $cf = new CodiceFiscale();
    $numerico = \ctype_digit($codice);
    $risultato = $numerico ? $cf->analizzaNumerico($codice) : $cf->analizza($codice);
    $verifica = [
        'codice' => $codice,
        'numerico' => $numerico,
        'risultato' => $risultato,
        'base' => null,
        'omocodie' => [],
    ];
    if ($risultato->isValido() && !$numerico) {
        $verifica['base'] = CodiceFiscale::calcolaCodiceBase($codice);
        $verifica['omocodie'] = CodiceFiscale::calcolaOmocodie($codice);
    }
}

if ($azione === 'calcola') {
    $data = \DateTimeImmutable::createFromFormat('!Y-m-d', campo('data'));
    if ($data === false || $data->format('Y-m-d') !== campo('data')) {
        $erroreCalcolo = 'Data di nascita non valida';
    } else {
        try {
            $calcolo = CodiceFiscale::calcolaCodiceFiscale(
                campo('cognome'),
                campo('nome'),
                $data,
                campo('sesso'),
                codiceComune($comuni, campo('comune'))
            );
        } catch (\InvalidArgumentException $ex) {
            $erroreCalcolo = $ex->getMessage();
        }
    }
}

$sesso = campo('sesso');
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Codice fiscale: verifica e calcolo</title>
<meta name="description" content="Verifica e calcola online il codice fiscale italiano, anche omocodico: controllo del codice a 16 caratteri o 11 cifre e calcolo dai dati anagrafici.">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "@id": "https://www.sndesign.it/codice-fiscale/#app",
  "name": "Codice fiscale: verifica e calcolo",
  "description": "Verifica e calcola online il codice fiscale italiano, anche omocodico: controllo del codice a 16 caratteri o 11 cifre e calcolo dai dati anagrafici.",
  "url": "https://www.sndesign.it/codice-fiscale/",
  "applicationCategory": "UtilitiesApplication",
  "operatingSystem": "Any",
  "inLanguage": "it",
  "isAccessibleForFree": true,
  "offers": { "@type": "Offer", "price": "0", "priceCurrency": "EUR" },
  "author": {
    "@type": "Person",
    "@id": "https://www.sndesign.it/#person",
    "name": "Simone Nigro",
    "url": "https://www.sndesign.it/"
  }
}
</script>
<style>
  :root { color-scheme: light dark; --bordo: #8884; --ok: #1a7f37; --ko: #cf222e; }
  @media (prefers-color-scheme: dark) { :root { --ok: #3fb950; --ko: #ff7b72; } }
  * { box-sizing: border-box; }
  body { background: Canvas; font: 16px/1.5 system-ui, sans-serif; max-width: 42rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
  h1 { font-size: 1.6rem; margin: 0 0 .25rem; }
  h2 { font-size: 1.15rem; margin: 0 0 .75rem; }
  section { border: 1px solid var(--bordo); border-radius: .5rem; padding: 1rem; margin: 1.25rem 0; }
  label { display: block; font-size: .9rem; margin: .6rem 0 .2rem; }
  input, select, button { font: inherit; width: 100%; padding: .5rem .6rem; border: 1px solid var(--bordo); border-radius: .35rem; }
  .riga { display: grid; grid-template-columns: 1fr 1fr; gap: 0 .75rem; }
  button { margin-top: 1rem; cursor: pointer; background: #0969da; color: #fff; border: 0; }
  .codice { font-family: ui-monospace, monospace; letter-spacing: .05em; }
  .ok { color: var(--ok); font-weight: 600; }
  .ko { color: var(--ko); font-weight: 600; }
  dl { display: grid; grid-template-columns: auto 1fr; gap: .2rem 1rem; margin: .75rem 0 0; }
  dt { opacity: .7; }
  dd { margin: 0; }
  ol { margin: .25rem 0 0; padding-left: 1.5rem; }
  small, footer { opacity: .8; font-size: .85rem; }
</style>
</head>
<body>
<main>
<h1>Codice fiscale</h1>
<p><small>I dati non vengono salvati.</small></p>

<section>
  <h2>Verifica</h2>
  <form method="post">
    <input type="hidden" name="azione" value="verifica">
    <label for="codice">Codice fiscale (16 caratteri, oppure 11 cifre)</label>
    <input id="codice" name="codice" class="codice" maxlength="20" required autocomplete="off"
           value="<?= e($verifica['codice'] ?? '') ?>">
    <button type="submit">Verifica</button>
  </form>
<?php if ($verifica !== null) : ?>
  <?php $r = $verifica['risultato']; ?>
  <?php if ($r->isValido()) : ?>
  <p class="ok" id="esito">Codice valido</p>
    <?php if (!$verifica['numerico']) : ?>
  <dl>
    <dt>Sesso</dt><dd><?= $r->getSesso() === 'F' ? 'Femmina' : 'Maschio' ?></dd>
    <dt>Data di nascita</dt><dd><?= e($r->getDataNascita()->format('d/m/Y')) ?></dd>
    <dt>Luogo di nascita</dt><dd>
      <span class="codice"><?= e($r->getComuneNascita()) ?></span>
      <?php $nome = nomeComune($comuni, (string) $r->getComuneNascita()); ?>
      <?php if ($nome !== null) : ?>
      <span id="comune-nascita"><?= e($nome) ?></span>
      <?php elseif ($comuni !== []) : ?>
      <br><small>Codice non presente nell'elenco ANPR: può essere uno stato estero che non esiste più.</small>
      <?php endif; ?>
    </dd>
      <?php if ($verifica['base'] !== $verifica['codice']) : ?>
    <dt>Codice di base</dt><dd class="codice"><?= e($verifica['base']) ?></dd>
      <?php endif; ?>
  </dl>
  <p><small>Il secolo della data non è nel codice: è scelto in modo che la data non sia nel futuro.</small></p>
  <details>
    <summary>Varianti per omocodia</summary>
    <ol class="codice">
      <?php foreach ($verifica['omocodie'] as $omocodia) : ?>
      <li><?= e($omocodia) ?></li>
      <?php endforeach; ?>
    </ol>
  </details>
    <?php else : ?>
  <p><small>Codice numerico di società, enti o codice provvisorio: è verificata solo la cifra di controllo.</small></p>
    <?php endif; ?>
  <?php else : ?>
  <p class="ko" id="esito">Codice non valido: <?= e($r->getErrore()) ?></p>
  <?php endif; ?>
<?php endif; ?>
</section>

<section>
  <h2>Calcolo</h2>
  <form method="post">
    <input type="hidden" name="azione" value="calcola">
    <div class="riga">
      <div>
        <label for="cognome">Cognome</label>
        <input id="cognome" name="cognome" required value="<?= e(campo('cognome')) ?>">
      </div>
      <div>
        <label for="nome">Nome</label>
        <input id="nome" name="nome" required value="<?= e(campo('nome')) ?>">
      </div>
      <div>
        <label for="data">Data di nascita</label>
        <input id="data" name="data" type="date" required value="<?= e(campo('data')) ?>">
      </div>
      <div>
        <label for="sesso">Sesso</label>
        <select id="sesso" name="sesso">
          <option value="M"<?= $sesso === 'F' ? '' : ' selected' ?>>Maschio</option>
          <option value="F"<?= $sesso === 'F' ? ' selected' : '' ?>>Femmina</option>
        </select>
      </div>
    </div>
<?php if ($comuni !== []) : ?>
    <label for="comune">Comune o stato estero di nascita, oppure il codice catastale</label>
    <input id="comune" name="comune" list="elenco-comuni" required autocomplete="off" value="<?= e(campo('comune')) ?>">
    <datalist id="elenco-comuni"></datalist>
    <script>
      // L'elenco (circa 10.000 voci) si carica al primo uso del campo e resta in cache
      document.getElementById('comune').addEventListener('focus', function () {
        fetch('comuni.txt').then(function (r) { return r.ok ? r.text() : ''; }).then(function (testo) {
          var lista = document.getElementById('elenco-comuni');
          testo.split('\n').forEach(function (voce) {
            if (voce) { lista.appendChild(new Option(voce)); }
          });
        });
      }, { once: true });
    </script>
<?php else : ?>
    <label for="comune">Codice catastale del comune o stato estero di nascita (per esempio H501 per Roma)</label>
    <input id="comune" name="comune" class="codice" maxlength="4" required pattern="[A-Za-z][0-9]{3}"
           value="<?= e(campo('comune')) ?>">
<?php endif; ?>
    <button type="submit">Calcola</button>
  </form>
<?php if ($calcolo !== null) : ?>
  <p>Codice fiscale: <strong class="codice" id="risultato"><?= e($calcolo) ?></strong></p>
  <p><small>È il codice di base: in caso di omocodia l'Agenzia delle Entrate può averne assegnato una variante.</small></p>
<?php elseif ($erroreCalcolo !== null) : ?>
  <p class="ko"><?= e($erroreCalcolo) ?></p>
<?php endif; ?>
</section>
</main>

<footer>
  Fatto con la libreria open source
  <a href="https://github.com/nigrosimone/codice-fiscale">nigrosimone/codice-fiscale</a>.
<?php if ($comuni !== []) : ?>
  Elenco dei comuni e degli stati esteri: ANPR.
<?php endif; ?>
</footer>
</body>
</html>
