<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;

class DataNascitaTest extends TestCase
{
    /**
     * @dataProvider dataNascitaDataProvider
     */
    public function test_data_nascita($nascita, $sesso, $riferimento, $attesa)
    {
        $codice = CodiceFiscale::calcolaCodiceFiscale("Rossi", "Mario", new DateTime($nascita), $sesso, "H501");

        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale($codice));

        $data = $cf->getDataNascita(new DateTime($riferimento));
        self::assertInstanceOf(DateTimeImmutable::class, $data);
        self::assertSame($attesa, $data->format("Y-m-d H:i:s"));
    }

    public function dataNascitaDataProvider(): array
    {
        return [
            "secolo scorso" => ["1980-01-01", "M", "2026-12-08", "1980-01-01 00:00:00"],
            "questo secolo" => ["2005-06-15", "F", "2026-12-08", "2005-06-15 00:00:00"],
            "29 febbraio 2000" => ["2000-02-29", "M", "2026-12-08", "2000-02-29 00:00:00"],
            "nato il giorno del riferimento" => ["2026-12-08", "M", "2026-12-08 18:30", "2026-12-08 00:00:00"],
            "stesso anno ma dopo il riferimento" => ["1926-12-31", "M", "2026-12-08", "1926-12-31 00:00:00"],
            "riferimento nel passato" => ["1895-03-10", "F", "1990-06-01", "1895-03-10 00:00:00"],
            "oltre 100 anni, secolo sbagliato" => ["1910-05-05", "M", "2026-12-08", "2010-05-05 00:00:00"],
        ];
    }

    public function test_data_nascita_con_omocodia()
    {
        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale("LRNCSTVQBLUFMLQL"));
        self::assertSame("1994-02-08", $cf->getDataNascita(new DateTime("2026-12-08"))->format("Y-m-d"));
    }

    public function test_riferimento_di_default_e_oggi()
    {
        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale("RSSMRA80A01H501U"));
        self::assertLessThanOrEqual(new DateTimeImmutable(), $cf->getDataNascita());
    }

    public function test_codice_non_valido()
    {
        $cf = new CodiceFiscale();
        self::assertNull($cf->getDataNascita());
        self::assertFalse($cf->validaCodiceFiscale("RSSMRA80A01H501A"));
        self::assertNull($cf->getDataNascita());
    }
}
