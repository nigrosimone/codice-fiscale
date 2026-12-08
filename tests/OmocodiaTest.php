<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;

class OmocodiaTest extends TestCase
{
    private const BASE = "LRNCST94B08F104C";

    private const OMOCODIE = [
        "LRNCST94B08F10QZ",
        "LRNCST94B08F1LQK",
        "LRNCST94B08FMLQC",
        "LRNCST94B0UFMLQZ",
        "LRNCST94BLUFMLQK",
        "LRNCST9QBLUFMLQW",
        "LRNCSTVQBLUFMLQL"
    ];

    public function test_omocodie_dal_codice_di_base()
    {
        self::assertSame(self::OMOCODIE, CodiceFiscale::calcolaOmocodie(self::BASE));
    }

    public function test_omocodie_da_un_codice_omocodico()
    {
        self::assertSame(self::OMOCODIE, CodiceFiscale::calcolaOmocodie(strtolower(self::OMOCODIE[3])));
    }

    public function test_codice_base()
    {
        self::assertSame(self::BASE, CodiceFiscale::calcolaCodiceBase(self::BASE));
        foreach (self::OMOCODIE as $omocodia) {
            self::assertSame(self::BASE, CodiceFiscale::calcolaCodiceBase($omocodia));
        }
    }

    public function test_omocodie_codice_non_valido()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Codice fiscale non corretto");

        CodiceFiscale::calcolaOmocodie("LRNCST94B08F104A");
    }

    public function test_codice_base_omocodia_non_canonica()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Alterazione per omocodia non valida");

        CodiceFiscale::calcolaCodiceBase("LRNCST94B08F1L4N");
    }
}
