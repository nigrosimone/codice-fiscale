<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;

class CodiceFiscaleNumericoTest extends TestCase
{
    /**
     * @dataProvider validiDataProvider
     */
    public function test_codice_valido($codiceFiscale)
    {
        $cf = new CodiceFiscale();

        self::assertTrue($cf->validaCodiceFiscaleNumerico($codiceFiscale), $cf->getErrore() ?? "");
        self::assertTrue($cf->getIsValido());
        self::assertNull($cf->getErrore());
        self::assertNull($cf->getSesso());
        self::assertNull($cf->getDataNascita());
    }

    public function validiDataProvider(): array
    {
        return [
            "Agenzia delle Entrate" => ["06363391001"],
            "INPS" => ["80078750587"],
            "Roma Capitale" => ["02438750586"],
        ];
    }

    /**
     * @dataProvider nonValidiDataProvider
     */
    public function test_codice_non_valido($codiceFiscale, $errore)
    {
        $cf = new CodiceFiscale();

        self::assertFalse($cf->validaCodiceFiscaleNumerico($codiceFiscale));
        self::assertFalse($cf->getIsValido());
        self::assertSame($errore, $cf->getErrore());
    }

    public function nonValidiDataProvider(): array
    {
        return [
            ["", "Codice da analizzare assente"],
            ["0636339100", "Lunghezza codice da analizzare non corretta"],
            ["RSSMRA80A01H501U", "Lunghezza codice da analizzare non corretta"],
            ["0636339100A", "Il codice da analizzare contiene caratteri non corretti"],
            ["0636339100 ", "Il codice da analizzare contiene caratteri non corretti"],
            ["00000000000", "Il codice da analizzare contiene caratteri non corretti"],
            ["06363391002", "Codice fiscale non corretto"],
            ["60363391001", "Codice fiscale non corretto"],
        ];
    }

    public function test_reset_dopo_codice_alfanumerico()
    {
        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale("RSSMRA80A01H501U"));
        self::assertTrue($cf->validaCodiceFiscaleNumerico("06363391001"));
        self::assertNull($cf->getSesso());
        self::assertNull($cf->getComuneNascita());
    }
}
