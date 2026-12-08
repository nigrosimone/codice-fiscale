<?php
require_once __DIR__ . "/../src/CodiceFiscale.php";
use PHPUnit\Framework\TestCase;
use NigroSimone\CodiceFiscale;
use NigroSimone\RisultatoValidazione;

class RisultatoValidazioneTest extends TestCase
{
    public function test_codice_valido()
    {
        $risultato = (new CodiceFiscale())->analizza("RSSLRA80A41H501X");

        self::assertTrue($risultato->isValido());
        self::assertNull($risultato->getErrore());
        self::assertSame("F", $risultato->getSesso());
        self::assertSame("H501", $risultato->getComuneNascita());
        self::assertSame("80", $risultato->getAnnoNascita());
        self::assertSame("01", $risultato->getMeseNascita());
        self::assertSame("01", $risultato->getGiornoNascita());
        self::assertSame("1980-01-01", $risultato->getDataNascita(new DateTime("2026-12-08"))->format("Y-m-d"));
    }

    public function test_codice_non_valido()
    {
        $risultato = (new CodiceFiscale())->analizza("RSSMRA80A01H501A");

        self::assertFalse($risultato->isValido());
        self::assertSame("Codice fiscale non corretto", $risultato->getErrore());
        self::assertNull($risultato->getSesso());
        self::assertNull($risultato->getDataNascita());
    }

    public function test_codice_numerico()
    {
        $cf = new CodiceFiscale();

        self::assertTrue($cf->analizzaNumerico("06363391001")->isValido());
        self::assertSame("Codice fiscale non corretto", $cf->analizzaNumerico("06363391002")->getErrore());
    }

    public function test_i_risultati_restano_indipendenti()
    {
        $cf = new CodiceFiscale();
        $primo = $cf->analizza("RSSMRA80A01H501U");
        $secondo = $cf->analizza("RSSLRA80A41H501X");

        self::assertSame("M", $primo->getSesso());
        self::assertSame("F", $secondo->getSesso());
    }

    public function test_analizza_non_modifica_l_oggetto()
    {
        $cf = new CodiceFiscale();
        self::assertTrue($cf->validaCodiceFiscale("RSSMRA80A01H501U"));

        self::assertFalse($cf->analizza("RSSMRA80A01H501A")->isValido());
        self::assertFalse($cf->analizzaNumerico("0")->isValido());

        self::assertTrue($cf->getIsValido());
        self::assertNull($cf->getErrore());
        self::assertSame("M", $cf->getSesso());
    }

    public function test_analizza_usa_il_validatore_comune()
    {
        $cf = new CodiceFiscale();
        $cf->setValidatoreComune(function (string $comune): bool {
            return $comune === "F205";
        });

        $risultato = $cf->analizza("RSSMRA80A01H501U");
        self::assertFalse($risultato->isValido());
        self::assertSame("Codice del comune non valido", $risultato->getErrore());
    }

    public function test_getter_prima_di_ogni_validazione()
    {
        $cf = new CodiceFiscale();

        self::assertFalse($cf->getIsValido());
        self::assertNull($cf->getErrore());
        self::assertNull($cf->getDataNascita());
    }

    public function test_il_risultato_e_immutabile()
    {
        $classe = new ReflectionClass(RisultatoValidazione::class);

        self::assertTrue($classe->isFinal());
        foreach ($classe->getMethods(ReflectionMethod::IS_PUBLIC) as $metodo) {
            self::assertStringStartsNotWith("set", $metodo->getName());
        }
        foreach ($classe->getProperties() as $proprieta) {
            self::assertTrue($proprieta->isPrivate());
        }
    }
}
