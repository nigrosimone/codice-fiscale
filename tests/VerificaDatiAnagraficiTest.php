<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;

class VerificaDatiAnagraficiTest extends TestCase
{
    /**
     * @dataProvider corrispondeDataProvider
     */
    public function test_codice_corrisponde($codiceFiscale)
    {
        self::assertTrue(
            CodiceFiscale::verificaDatiAnagrafici($codiceFiscale, "Rossi", "Mario", new DateTime("1980-01-01"), "M", "H501")
        );
    }

    public function test_confronto_solo_sulle_terne()
    {
        // Russo e Rossi, Maria e Mario hanno le stesse terne: il codice non li distingue
        self::assertTrue(
            CodiceFiscale::verificaDatiAnagrafici("RSSMRA80A01H501U", "Russo", "Maria", new DateTime("1980-01-01"), "M", "H501")
        );
    }

    public function corrispondeDataProvider(): array
    {
        return [
            "codice di base" => ["RSSMRA80A01H501U"],
            "minuscole" => ["rssmra80a01h501u"],
            "omocodia di primo livello" => ["RSSMRA80A01H50MM"],
            "omocodia di secondo livello" => ["RSSMRA80A01H5LMX"],
        ];
    }

    /**
     * @dataProvider nonCorrispondeDataProvider
     */
    public function test_codice_non_corrisponde($codiceFiscale, $cognome, $nome, $data, $sesso, $comune)
    {
        self::assertFalse(
            CodiceFiscale::verificaDatiAnagrafici($codiceFiscale, $cognome, $nome, new DateTime($data), $sesso, $comune)
        );
    }

    public function nonCorrispondeDataProvider(): array
    {
        return [
            "cognome diverso" => ["RSSMRA80A01H501U", "Bianchi", "Mario", "1980-01-01", "M", "H501"],
            "nome diverso" => ["RSSMRA80A01H501U", "Rossi", "Luigi", "1980-01-01", "M", "H501"],
            "data diversa" => ["RSSMRA80A01H501U", "Rossi", "Mario", "1980-01-02", "M", "H501"],
            "anno diverso" => ["RSSMRA80A01H501U", "Rossi", "Mario", "1981-01-01", "M", "H501"],
            "sesso diverso" => ["RSSMRA80A01H501U", "Rossi", "Mario", "1980-01-01", "F", "H501"],
            "comune diverso" => ["RSSMRA80A01H501U", "Rossi", "Mario", "1980-01-01", "M", "F205"],
            "codice non valido" => ["RSSMRA80A01H501A", "Rossi", "Mario", "1980-01-01", "M", "H501"],
            "omocodia non canonica" => ["RSSMRA80A01H5L1F", "Rossi", "Mario", "1980-01-01", "M", "H501"],
        ];
    }

    public function test_dati_non_validi()
    {
        $this->expectException(InvalidArgumentException::class);

        CodiceFiscale::verificaDatiAnagrafici("RSSMRA80A01H501U", "Rossi", "Mario", new DateTime("1980-01-01"), "X", "H501");
    }
}
