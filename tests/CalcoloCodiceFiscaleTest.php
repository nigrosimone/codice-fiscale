<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;

class CalcoloCodiceFiscaleTest extends TestCase
{
    public function test_calcolo_codice_noto()
    {
        self::assertSame(
            "RSSMRA80A01H501U",
            CodiceFiscale::calcolaCodiceFiscale("Rossi", "Mario", new DateTime("1980-01-01"), "M", "H501")
        );
    }

    /**
     * @dataProvider calcoloDataProvider
     */
    public function test_calcolo($cognome, $nome, $data, $sesso, $comune, $atteso)
    {
        $codice = CodiceFiscale::calcolaCodiceFiscale($cognome, $nome, new DateTimeImmutable($data), $sesso, $comune);

        self::assertSame($atteso, substr($codice, 0, 15));

        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale($codice), $cf->getErrore() ?? "");
        self::assertSame(strtoupper($sesso), $cf->getSesso());
        self::assertSame(substr($data, 8, 2), $cf->getGiornoNascita());
    }

    public function calcoloDataProvider(): array
    {
        return [
            "nome con piu' di tre consonanti" => ["Bianchi", "Gianfranco", "1975-09-14", "M", "F205", "BNCGFR75P14F205"],
            "donna, giorno piu' 40" => ["Verdi", "Anna", "1990-12-31", "F", "L219", "VRDNNA90T71L219"],
            "cognome corto" => ["Fo", "Dario", "1926-03-24", "M", "E734", "FOXDRA26C24E734"],
            "solo vocali" => ["Ai", "Ugo", "2001-06-05", "M", "Z133", "AIXGUO01H05Z133"],
            "apostrofo, spazi e minuscole" => ["d'Angelo", "maria rosa", "1985-07-02", "f", "a944", "DNGMRS85L42A944"],
            "lettera accentata" => ["Bò", "Nicolò", "1999-02-28", "M", "H501", "BOXNCL99B28H501"],
        ];
    }

    /**
     * @dataProvider datiNonValidiDataProvider
     */
    public function test_dati_non_validi($cognome, $nome, $sesso, $comune, $messaggio)
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($messaggio);

        CodiceFiscale::calcolaCodiceFiscale($cognome, $nome, new DateTime("1980-01-01"), $sesso, $comune);
    }

    public function datiNonValidiDataProvider(): array
    {
        return [
            ["Rossi", "Mario", "X", "H501", "Sesso non valido"],
            ["Rossi", "Mario", "M", "H50", "Codice del comune non valido"],
            ["Rossi", "Mario", "M", "N501", "Codice del comune non valido"],
            ["123", "Mario", "M", "H501", "Cognome non valido"],
            ["Rossi", "", "M", "H501", "Nome non valido"],
        ];
    }
}
