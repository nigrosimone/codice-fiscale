<?php
declare(strict_types = 1);

namespace NigroSimone;

/**
 * Classe per la validazione dei Codici fiscali
 *
 * @author SimoneNigro
 * @link https://github.com/nigrosimone/
 */
class CodiceFiscale
{

    /**
     * Consonanti e vocali secondo le regole del codice fiscale: la Y e' una
     * consonante, le vocali sono le cinque dell'alfabeto latino.
     */
    private const CONSONANTI = 'BCDFGHJKLMNPQRSTVWXYZ';

    private const VOCALI = 'AEIOU';

    /**
     * Terna di cognome o nome.
     *
     * Le terne non sono tre lettere qualsiasi: si prendono le consonanti
     * nell'ordine, poi le vocali nell'ordine, e si riempie con X se le lettere
     * disponibili sono meno di tre. La forma risultante e' sempre
     * "consonanti, vocali, X di riempimento", quindi una vocale non puo' essere
     * seguita da una consonante diversa dalla X. Su tre caratteri le
     * decomposizioni possibili sono le sette elencate qui.
     */
    private const REGEX_TERNA = '(?:[' . self::CONSONANTI . ']{3}'
        . '|[' . self::CONSONANTI . ']{2}[' . self::VOCALI . ']'
        . '|[' . self::CONSONANTI . '][' . self::VOCALI . ']{2}'
        . '|[' . self::VOCALI . ']{3}'
        . '|[' . self::CONSONANTI . '][' . self::VOCALI . ']X'
        . '|[' . self::VOCALI . ']{2}X'
        . '|[' . self::VOCALI . ']XX)';

    /**
     * Espressione regolare per il controllo formale del codice fiscale.
     *
     * Le prime sei lettere sono le due terne di cognome e nome, ognuna vincolata
     * alla forma descritta in REGEX_TERNA: 12.251 combinazioni su 17.576, quindi
     * meno della meta' dei prefissi di sei lettere e' ammissibile.
     *
     * Le posizioni numeriche (anno, giorno e le ultime tre cifre del comune) accettano
     * anche le lettere previste dall'alterazione per omocodia (L, M, N, P, Q, R, S, T, U, V),
     * mentre il mese e' limitato alle dodici lettere effettivamente in uso.
     * Il controllo viene eseguito PRIMA di ogni accesso alle tabelle di decodifica,
     * in modo che nessun carattere estraneo possa raggiungerle.
     *
     * La lettera iniziale del codice catastale e' limitata a quelle realmente in uso:
     * i comuni italiani vanno da A a M sull'alfabeto italiano, che non comprende la J
     * e la K, mentre la Z e' riservata agli stati esteri. Le lettere da N a Y non sono
     * mai state assegnate. Restano invece non verificate le tre cifre successive:
     * non tutti i codici formalmente ammessi esistono nell'elenco ANCI.
     *
     * La regex ammette una lettera di omocodia in ognuna delle sette posizioni in
     * modo indipendente: che le sostituzioni siano contigue e allineate a destra
     * e' verificato a parte, in fase di decodifica.
     */
    private const REGEX_CODICEFISCALE = '/^' . self::REGEX_TERNA . self::REGEX_TERNA
        . '[0-9LMNPQRSTUV]{2}[ABCDEHLMPRST][0-9LMNPQRSTUV]{2}[A-ILMZ][0-9LMNPQRSTUV]{3}[A-Z]$/';

    // Lunghezza del codice fiscale
    private const LUNGHEZZA_CODICEFISCALE = 16;

    // Carattere utilizzato per le donne
    private const CHAR_FEMMINA = "F";

    // Carattere utilizzato per gli uomini
    private const CHAR_MASCHIO = "M";

    // Valore sommato al giorno di nascita per i codici fiscali femminili
    private const OFFSET_FEMMINA = 40;

    /**
     * Lista sostituzioni per omocodia.
     *
     * Contiene le sole lettere ammesse: le cifre e i caratteri non validi sono gia'
     * stati esclusi dal controllo formale, quindi un isset() basta a distinguerle.
     */
    private const LISTA_DEC_OMOCODIA = [
        "L" => "0",
        "M" => "1",
        "N" => "2",
        "P" => "3",
        "Q" => "4",
        "R" => "5",
        "S" => "6",
        "T" => "7",
        "U" => "8",
        "V" => "9"
    ];

    /**
     * Posizioni dei caratteri numerici interessati dall'alterazione per omocodia,
     * elencate DA DESTRA A SINISTRA.
     *
     * L'ordine e' significativo: la sostituzione parte dalla cifra piu' a destra e
     * procede verso sinistra senza salti, quindi le posizioni alterate sono sempre
     * un prefisso di questa lista. Percorrerla in quest'ordine permette di
     * verificare la regola in un solo passaggio.
     */
    private const LISTA_SOST_OMOCODIA = [
        14,
        13,
        12,
        10,
        9,
        7,
        6
    ];

    /**
     * Lista peso caratteri PARI
     */
    private const LISTA_CARATTERI_PARI = [
        "0" => 0,
        "1" => 1,
        "2" => 2,
        "3" => 3,
        "4" => 4,
        "5" => 5,
        "6" => 6,
        "7" => 7,
        "8" => 8,
        "9" => 9,
        "A" => 0,
        "B" => 1,
        "C" => 2,
        "D" => 3,
        "E" => 4,
        "F" => 5,
        "G" => 6,
        "H" => 7,
        "I" => 8,
        "J" => 9,
        "K" => 10,
        "L" => 11,
        "M" => 12,
        "N" => 13,
        "O" => 14,
        "P" => 15,
        "Q" => 16,
        "R" => 17,
        "S" => 18,
        "T" => 19,
        "U" => 20,
        "V" => 21,
        "W" => 22,
        "X" => 23,
        "Y" => 24,
        "Z" => 25
    ];

    /**
     * Lista peso caratteri DISPARI
     */
    private const LISTA_CARATTERI_DISPARI = [
        "0" => 1,
        "1" => 0,
        "2" => 5,
        "3" => 7,
        "4" => 9,
        "5" => 13,
        "6" => 15,
        "7" => 17,
        "8" => 19,
        "9" => 21,
        "A" => 1,
        "B" => 0,
        "C" => 5,
        "D" => 7,
        "E" => 9,
        "F" => 13,
        "G" => 15,
        "H" => 17,
        "I" => 19,
        "J" => 21,
        "K" => 2,
        "L" => 4,
        "M" => 18,
        "N" => 20,
        "O" => 11,
        "P" => 3,
        "Q" => 6,
        "R" => 8,
        "S" => 12,
        "T" => 14,
        "U" => 16,
        "V" => 10,
        "W" => 22,
        "X" => 25,
        "Y" => 24,
        "Z" => 23
    ];

    /**
     * Lista calcolo codice CONTROLLO (carattere 16): l'indice e' il resto della divisione per 26
     */
    private const LISTA_CODICE_CONTROLLO = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";

    /**
     * Array per il calcolo del mese
     */
    private const LISTA_DEC_MESI = [
        "A" => "01",
        "B" => "02",
        "C" => "03",
        "D" => "04",
        "E" => "05",
        "H" => "06",
        "L" => "07",
        "M" => "08",
        "P" => "09",
        "R" => "10",
        "S" => "11",
        "T" => "12"
    ];

    /**
     * Numero massimo di giorni per ogni mese.
     *
     * Febbraio ammette il 29, che e' poi verificato sull'anno a parte.
     */
    private const LISTA_GIORNI_MESE = [
        "01" => 31,
        "02" => 29,
        "03" => 31,
        "04" => 30,
        "05" => 31,
        "06" => 30,
        "07" => 31,
        "08" => 31,
        "09" => 30,
        "10" => 31,
        "11" => 30,
        "12" => 31
    ];

    /**
     * Lettere accentate e varianti ricondotte alla lettera base prima del calcolo
     * delle terne. Le altre lettere non latine sono scartate.
     */
    private const LISTA_TRASLITTERAZIONE = [
        "À" => "A", "Á" => "A", "Â" => "A", "Ã" => "A", "Ä" => "A", "Å" => "A",
        "à" => "A", "á" => "A", "â" => "A", "ã" => "A", "ä" => "A", "å" => "A",
        "È" => "E", "É" => "E", "Ê" => "E", "Ë" => "E",
        "è" => "E", "é" => "E", "ê" => "E", "ë" => "E",
        "Ì" => "I", "Í" => "I", "Î" => "I", "Ï" => "I",
        "ì" => "I", "í" => "I", "î" => "I", "ï" => "I",
        "Ò" => "O", "Ó" => "O", "Ô" => "O", "Õ" => "O", "Ö" => "O",
        "ò" => "O", "ó" => "O", "ô" => "O", "õ" => "O", "ö" => "O",
        "Ù" => "U", "Ú" => "U", "Û" => "U", "Ü" => "U",
        "ù" => "U", "ú" => "U", "û" => "U", "ü" => "U",
        "Ç" => "C", "ç" => "C", "Ñ" => "N", "ñ" => "N"
    ];

    // Forma del codice catastale accettata dal calcolo
    private const REGEX_COMUNE = '/^[A-ILMZ][0-9]{3}$/';

    /**
     * Lista messaggi di Errore
     */
    private const LISTA_ERRORI = [
        0 => "Codice da analizzare assente",
        1 => "Lunghezza codice da analizzare non corretta",
        2 => "Il codice da analizzare contiene caratteri non corretti",
        3 => "Alterazione per omocodia non valida",
        4 => "Codice fiscale non corretto",
        5 => "Data di nascita non valida",
        6 => "Codice del comune non valido"
    ];

    /**
     * Validità del codice fiscale
     *
     * @var bool
     */
    private bool $isValido = false;

    /**
     * Sesso del codice fiscale
     *
     * @var string|null
     */
    private ?string $sesso = null;

    /**
     * Comune di nascita del codice fiscale
     *
     * @var string|null
     */
    private ?string $comuneNascita = null;

    /**
     * Giorno di nascita del codice fiscale
     *
     * @var string|null
     */
    private ?string $giornoNascita = null;

    /**
     * Mese di nascita del codice fiscale
     *
     * @var string|null
     */
    private ?string $meseNascita = null;

    /**
     * Anno di nascita del codice fiscale
     *
     * @var string|null
     */
    private ?string $annoNascita = null;

    /**
     * Primo errore generato nel processo di validazione
     *
     * @var string|null
     */
    private ?string $errore = null;

    /**
     * Validatore opzionale del codice catastale.
     *
     * La classe verifica la forma del codice catastale (lettera iniziale fra
     * quelle assegnate, poi tre cifre) ma non le tre cifre in se': servirebbe
     * l'elenco completo, che comprende anche i comuni soppressi, perche' il
     * codice fiscale di chi vi e' nato riporta il codice dell'epoca. Chi
     * disponga di quell'elenco lo puo' innestare qui.
     *
     * E' configurazione, non stato della singola validazione: resta impostato
     * fra chiamate successive e resettaProprieta() non lo azzera.
     *
     * @var \Closure|null
     */
    private ?\Closure $validatoreComune = null;

    /**
     * Torna true se il Codice Fiscale è valido
     *
     * @return boolean
     */
    public function getIsValido(): bool
    {
        return $this->isValido;
    }

    /**
     * Torna l'ultimo errore se presente
     *
     * @return string|null
     */
    public function getErrore(): ?string
    {
        return $this->errore;
    }

    /**
     * Torna il sesso del Codice Fiscale
     *
     * @return string|null
     */
    public function getSesso(): ?string
    {
        return $this->sesso;
    }

    /**
     * Torna il comune di nascita del Codice Fiscale
     *
     * @return string|null
     */
    public function getComuneNascita(): ?string
    {
        return $this->comuneNascita;
    }

    /**
     * Torna l'anno di nascita del Codice Fiscale
     *
     * @return string|null
     */
    public function getAnnoNascita(): ?string
    {
        return $this->annoNascita;
    }

    /**
     * Torna il mese di nascita del Codice Fiscale
     *
     * @return string|null
     */
    public function getMeseNascita(): ?string
    {
        return $this->meseNascita;
    }

    /**
     * Torna il giorno di nascita del Codice Fiscale
     *
     * @return string|null
     */
    public function getGiornoNascita(): ?string
    {
        return $this->giornoNascita;
    }

    /**
     * Torna la data di nascita completa del Codice Fiscale.
     *
     * L'anno ha due cifre: il secolo e' scelto in modo che la data non sia
     * successiva al riferimento, che di default e' oggi. Una persona nata piu'
     * di 100 anni prima del riferimento ha quindi la data sbagliata di un secolo.
     *
     * @param \DateTimeInterface|null $riferimento
     * @return \DateTimeImmutable|null
     */
    public function getDataNascita(?\DateTimeInterface $riferimento = null): ?\DateTimeImmutable
    {
        // Null anche per il codice numerico, che non contiene la data
        if ($this->annoNascita === null) {
            return null;
        }

        $riferimento = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            ($riferimento ?? new \DateTimeImmutable())->format('Y-m-d')
        );
        $anno = (int) $riferimento->format('Y');
        $anno += (int) $this->annoNascita - $anno % 100;

        $data = $this->creaData($anno);
        if ($data > $riferimento) {
            $data = $this->creaData($anno - 100);
        }

        return $data;
    }

    /**
     * Crea la data di nascita con l'anno indicato.
     *
     * @param int $anno
     * @return \DateTimeImmutable
     */
    private function creaData(int $anno): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            \sprintf('%04d-%s-%s', $anno, $this->meseNascita, $this->giornoNascita)
        );
    }

    /**
     * Innesta un validatore per il codice catastale, o lo rimuove passando null.
     *
     * Il callable riceve il codice catastale di 4 caratteri gia' risolto da
     * eventuale omocodia (per "DLCFNC01L46H50MJ" riceve "H501", non "H50M") e
     * deve tornare true se il codice esiste. Senza validatore il comportamento
     * della classe non cambia.
     *
     * L'elenco va procurato a parte: quello ISTAT dei comuni contiene i soli
     * comuni attivi e usarlo da solo farebbe rifiutare i codici fiscali di chi
     * e' nato in un comune poi soppresso. Serve l'elenco completo dell'Agenzia
     * delle Entrate, che comprende i soppressi e gli stati esteri.
     *
     * @param callable|null $validatore
     * @return void
     */
    public function setValidatoreComune(?callable $validatore): void
    {
        $this->validatoreComune = $validatore === null
            ? null
            : \Closure::fromCallable($validatore);
    }

    /**
     * Valida il Codice Fiscale
     *
     * @param string $codiceFiscale
     * @return boolean
     */
    public function validaCodiceFiscale(string $codiceFiscale): bool
    {
        $this->resettaProprieta();

        // Verifico che il Codice Fiscale sia valorizzato
        if ($codiceFiscale === "") {
            return $this->impostaErrore(0);
        }

        // Verifico che la lunghezza sia esattamente di 16 caratteri
        if (\strlen($codiceFiscale) !== self::LUNGHEZZA_CODICEFISCALE) {
            return $this->impostaErrore(1);
        }

        // Converto in maiuscolo
        $codiceFiscale = \strtoupper($codiceFiscale);

        // Controllo che la forma sia corretta: da qui in poi ogni carattere è garantito
        // essere una chiave valida delle tabelle di decodifica
        if (!\preg_match(self::REGEX_CODICEFISCALE, $codiceFiscale)) {
            return $this->impostaErrore(2);
        }

        // Il carattere di controllo è calcolato sulla forma omocodica, quindi sul codice NON normalizzato
        if (self::calcolaCarattereControllo($codiceFiscale) !== $codiceFiscale[15]) {
            return $this->impostaErrore(4);
        }

        // Sostituzione per risolvere eventuali omocodie.
        // Le posizioni sono percorse da destra a sinistra, lo stesso verso in cui
        // l'Agenzia delle Entrate applica l'alterazione: una volta incontrata una
        // cifra non alterata, nessuna delle posizioni piu' a sinistra puo' essere
        // una lettera, altrimenti il codice non e' emettibile.
        $codiceFiscaleAdattato = $codiceFiscale;
        $attesaCifra = false;
        foreach (self::LISTA_SOST_OMOCODIA as $posizione) {
            $char = $codiceFiscaleAdattato[$posizione];
            if (!isset(self::LISTA_DEC_OMOCODIA[$char])) {
                $attesaCifra = true;
                continue;
            }
            if ($attesaCifra) {
                return $this->impostaErrore(3);
            }
            $codiceFiscaleAdattato[$posizione] = self::LISTA_DEC_OMOCODIA[$char];
        }

        // Estraggo i dati
        $meseNascita = self::LISTA_DEC_MESI[$codiceFiscaleAdattato[8]];
        $giornoNascita = (int) \substr($codiceFiscaleAdattato, 9, 2);
        $sesso = ($giornoNascita > self::OFFSET_FEMMINA) ? self::CHAR_FEMMINA : self::CHAR_MASCHIO;

        // Recupero giorno di nascita se Sesso=F
        if ($sesso === self::CHAR_FEMMINA) {
            $giornoNascita -= self::OFFSET_FEMMINA;
        }

        // Verifico che il giorno sia compatibile con il mese di nascita
        if ($giornoNascita < 1 || $giornoNascita > self::LISTA_GIORNI_MESE[$meseNascita]) {
            return $this->impostaErrore(5);
        }

        // Il secolo non e' noto, ma un anno e' bisestile solo se le ultime due cifre
        // sono divisibili per 4: con le altre il 29 febbraio non esiste in nessun secolo
        $annoNascita = \substr($codiceFiscaleAdattato, 6, 2);
        if ($giornoNascita === 29 && $meseNascita === "02" && (int) $annoNascita % 4 !== 0) {
            return $this->impostaErrore(5);
        }

        $comuneNascita = \substr($codiceFiscaleAdattato, 11, 4);

        // Verifica opzionale del codice catastale contro un elenco esterno
        if ($this->validatoreComune !== null && !($this->validatoreComune)($comuneNascita)) {
            return $this->impostaErrore(6);
        }

        $this->meseNascita = $meseNascita;
        $this->giornoNascita = \sprintf("%02d", $giornoNascita);
        $this->sesso = $sesso;
        $this->comuneNascita = $comuneNascita;
        $this->annoNascita = $annoNascita;

        // Controlli terminati
        $this->isValido = true;
        $this->errore = null;

        return true;
    }

    /**
     * Valida il codice fiscale numerico di 11 cifre: quello dei soggetti diversi
     * dalle persone fisiche e quello provvisorio.
     *
     * Le prime 10 cifre non sono verificate, l'ultima e' il carattere di controllo
     * (cifre in posizione pari raddoppiate, meno 9 se superano 9). I getter dei
     * dati anagrafici restano null.
     *
     * @param string $codiceFiscale
     * @return bool
     */
    public function validaCodiceFiscaleNumerico(string $codiceFiscale): bool
    {
        $this->resettaProprieta();

        if ($codiceFiscale === "") {
            return $this->impostaErrore(0);
        }

        if (\strlen($codiceFiscale) !== 11) {
            return $this->impostaErrore(1);
        }

        if (!\ctype_digit($codiceFiscale) || $codiceFiscale === "00000000000") {
            return $this->impostaErrore(2);
        }

        $somma = 0;
        for ($i = 0; $i < 10; $i++) {
            $cifra = (int) $codiceFiscale[$i];
            if ($i % 2 === 1) {
                $cifra *= 2;
                if ($cifra > 9) {
                    $cifra -= 9;
                }
            }
            $somma += $cifra;
        }

        if ((10 - $somma % 10) % 10 !== (int) $codiceFiscale[10]) {
            return $this->impostaErrore(4);
        }

        $this->isValido = true;

        return true;
    }

    /**
     * Calcola il codice fiscale a partire dai dati anagrafici.
     *
     * Torna sempre il codice di base, senza alterazione per omocodia. Il codice
     * catastale non e' verificato sull'elenco dei comuni, solo nella forma.
     *
     * @param string $cognome
     * @param string $nome
     * @param \DateTimeInterface $dataNascita
     * @param string $sesso "M" oppure "F"
     * @param string $comuneNascita codice catastale, per esempio "H501"
     * @return string
     * @throws \InvalidArgumentException se un dato non e' utilizzabile
     */
    public static function calcolaCodiceFiscale(
        string $cognome,
        string $nome,
        \DateTimeInterface $dataNascita,
        string $sesso,
        string $comuneNascita
    ): string {
        $sesso = \strtoupper($sesso);
        if ($sesso !== self::CHAR_MASCHIO && $sesso !== self::CHAR_FEMMINA) {
            throw new \InvalidArgumentException("Sesso non valido");
        }

        $comuneNascita = \strtoupper($comuneNascita);
        if (!\preg_match(self::REGEX_COMUNE, $comuneNascita)) {
            throw new \InvalidArgumentException("Codice del comune non valido");
        }

        $giorno = (int) $dataNascita->format("j");
        if ($sesso === self::CHAR_FEMMINA) {
            $giorno += self::OFFSET_FEMMINA;
        }

        $codice = self::calcolaTerna($cognome, false, "Cognome")
            . self::calcolaTerna($nome, true, "Nome")
            . $dataNascita->format("y")
            . \array_search($dataNascita->format("m"), self::LISTA_DEC_MESI, true)
            . \sprintf("%02d", $giorno)
            . $comuneNascita;

        return $codice . self::calcolaCarattereControllo($codice);
    }

    /**
     * Verifica che il codice fiscale corrisponda ai dati anagrafici.
     *
     * Il codice deve essere valido; un codice omocodico corrisponde se la sua
     * forma di base coincide con quella calcolata dai dati.
     *
     * @param string $codiceFiscale
     * @param string $cognome
     * @param string $nome
     * @param \DateTimeInterface $dataNascita
     * @param string $sesso "M" oppure "F"
     * @param string $comuneNascita codice catastale, per esempio "H501"
     * @return bool
     * @throws \InvalidArgumentException se un dato anagrafico non e' utilizzabile
     */
    public static function verificaDatiAnagrafici(
        string $codiceFiscale,
        string $cognome,
        string $nome,
        \DateTimeInterface $dataNascita,
        string $sesso,
        string $comuneNascita
    ): bool {
        $atteso = self::calcolaCodiceFiscale($cognome, $nome, $dataNascita, $sesso, $comuneNascita);

        if (!(new self())->validaCodiceFiscale($codiceFiscale)) {
            return false;
        }

        return self::rimuoviOmocodia($codiceFiscale) === $atteso;
    }

    /**
     * Torna il codice fiscale di base, senza alterazione per omocodia.
     *
     * @param string $codiceFiscale
     * @return string
     * @throws \InvalidArgumentException se il codice non e' valido
     */
    public static function calcolaCodiceBase(string $codiceFiscale): string
    {
        self::verificaValidita($codiceFiscale);

        return self::rimuoviOmocodia($codiceFiscale);
    }

    /**
     * Torna le 7 varianti per omocodia del codice fiscale, dal primo al settimo livello.
     *
     * Le cifre sono sostituite da destra verso sinistra senza salti, come fa
     * l'Agenzia delle Entrate, quindi le varianti emettibili sono solo 7.
     * Il codice ricevuto puo' essere di base o gia' omocodico.
     *
     * @param string $codiceFiscale
     * @return string[]
     * @throws \InvalidArgumentException se il codice non e' valido
     */
    public static function calcolaOmocodie(string $codiceFiscale): array
    {
        self::verificaValidita($codiceFiscale);

        $codice = self::rimuoviOmocodia($codiceFiscale);
        $sostituzioni = \array_flip(self::LISTA_DEC_OMOCODIA);
        $omocodie = [];
        foreach (self::LISTA_SOST_OMOCODIA as $posizione) {
            $codice[$posizione] = $sostituzioni[$codice[$posizione]];
            $omocodie[] = \substr($codice, 0, 15) . self::calcolaCarattereControllo($codice);
        }

        return $omocodie;
    }

    /**
     * Lancia un'eccezione con il messaggio di errore se il codice non e' valido.
     *
     * @param string $codiceFiscale
     * @return void
     * @throws \InvalidArgumentException
     */
    private static function verificaValidita(string $codiceFiscale): void
    {
        $cf = new self();
        if (!$cf->validaCodiceFiscale($codiceFiscale)) {
            throw new \InvalidArgumentException((string) $cf->getErrore());
        }
    }

    /**
     * Riporta le cifre alterate per omocodia e ricalcola il carattere di controllo.
     *
     * @param string $codiceFiscale codice gia' validato
     * @return string
     */
    private static function rimuoviOmocodia(string $codiceFiscale): string
    {
        $codiceFiscale = \strtoupper($codiceFiscale);
        foreach (self::LISTA_SOST_OMOCODIA as $posizione) {
            $codiceFiscale[$posizione] = self::LISTA_DEC_OMOCODIA[$codiceFiscale[$posizione]]
                ?? $codiceFiscale[$posizione];
        }

        return \substr($codiceFiscale, 0, 15) . self::calcolaCarattereControllo($codiceFiscale);
    }

    /**
     * Calcola la terna di cognome o nome: consonanti, poi vocali, poi X.
     * Per il nome con piu' di tre consonanti si prendono la prima, la terza e la quarta.
     *
     * @param string $valore
     * @param bool $isNome
     * @param string $campo nome del campo per il messaggio di errore
     * @return string
     */
    private static function calcolaTerna(string $valore, bool $isNome, string $campo): string
    {
        $lettere = (string) \preg_replace(
            '/[^A-Z]/',
            '',
            \strtoupper(\strtr($valore, self::LISTA_TRASLITTERAZIONE))
        );
        if ($lettere === "") {
            throw new \InvalidArgumentException($campo . " non valido");
        }

        $consonanti = (string) \preg_replace('/[AEIOU]/', '', $lettere);
        $vocali = (string) \preg_replace('/[^AEIOU]/', '', $lettere);

        if ($isNome && \strlen($consonanti) > 3) {
            return $consonanti[0] . $consonanti[2] . $consonanti[3];
        }

        return \substr($consonanti . $vocali . "XXX", 0, 3);
    }

    /**
     * Calcola il carattere di controllo sui primi 15 caratteri del codice.
     *
     * @param string $codice almeno 15 caratteri gia' validati
     * @return string
     */
    private static function calcolaCarattereControllo(string $codice): string
    {
        $somma = self::LISTA_CARATTERI_DISPARI[$codice[14]];

        // Giro sui primi 14 elementi a passo due
        for ($i = 0; $i < 13; $i += 2) {
            $somma += self::LISTA_CARATTERI_DISPARI[$codice[$i]]
                + self::LISTA_CARATTERI_PARI[$codice[$i + 1]];
        }

        return self::LISTA_CODICE_CONTROLLO[$somma % 26];
    }

    /**
     * Resetta le proprietà della classe
     *
     * @return void
     */
    private function resettaProprieta(): void
    {
        $this->isValido = false;
        $this->sesso = null;
        $this->comuneNascita = null;
        $this->giornoNascita = null;
        $this->meseNascita = null;
        $this->annoNascita = null;
        $this->errore = null;
    }

    /**
     * Registra l'errore di validazione e torna sempre false
     *
     * @param integer $errorNumber
     * @return boolean
     */
    private function impostaErrore(int $errorNumber): bool
    {
        $this->errore = self::LISTA_ERRORI[$errorNumber] ?? "Eccezione non gestita";
        $this->isValido = false;

        return false;
    }
}
