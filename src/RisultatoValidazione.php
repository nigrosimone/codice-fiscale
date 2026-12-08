<?php
declare(strict_types = 1);

namespace NigroSimone;

/**
 * Risultato immutabile della validazione di un codice fiscale.
 *
 * @author SimoneNigro
 * @link https://github.com/nigrosimone/
 */
final class RisultatoValidazione
{
    private bool $valido;

    private ?string $errore;

    private ?string $sesso;

    private ?string $comuneNascita;

    private ?string $annoNascita;

    private ?string $meseNascita;

    private ?string $giornoNascita;

    /**
     * @internal creato da CodiceFiscale::analizza() e analizzaNumerico()
     */
    public function __construct(
        bool $valido,
        ?string $errore,
        ?string $sesso = null,
        ?string $comuneNascita = null,
        ?string $annoNascita = null,
        ?string $meseNascita = null,
        ?string $giornoNascita = null
    ) {
        $this->valido = $valido;
        $this->errore = $errore;
        $this->sesso = $sesso;
        $this->comuneNascita = $comuneNascita;
        $this->annoNascita = $annoNascita;
        $this->meseNascita = $meseNascita;
        $this->giornoNascita = $giornoNascita;
    }

    /**
     * Torna true se il codice fiscale e' valido
     *
     * @return bool
     */
    public function isValido(): bool
    {
        return $this->valido;
    }

    /**
     * Torna il motivo per cui il codice non e' valido, null se e' valido
     *
     * @return string|null
     */
    public function getErrore(): ?string
    {
        return $this->errore;
    }

    /**
     * Torna il sesso, "M" oppure "F"
     *
     * @return string|null
     */
    public function getSesso(): ?string
    {
        return $this->sesso;
    }

    /**
     * Torna il codice catastale del comune di nascita, gia' risolto da omocodia
     *
     * @return string|null
     */
    public function getComuneNascita(): ?string
    {
        return $this->comuneNascita;
    }

    /**
     * Torna l'anno di nascita su due cifre
     *
     * @return string|null
     */
    public function getAnnoNascita(): ?string
    {
        return $this->annoNascita;
    }

    /**
     * Torna il mese di nascita su due cifre
     *
     * @return string|null
     */
    public function getMeseNascita(): ?string
    {
        return $this->meseNascita;
    }

    /**
     * Torna il giorno di nascita su due cifre
     *
     * @return string|null
     */
    public function getGiornoNascita(): ?string
    {
        return $this->giornoNascita;
    }

    /**
     * Torna la data di nascita completa.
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
}
