<?php

namespace App\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * La période regardée dans l'administration : les N derniers jours, comptés
 * en journées locales (config eureka.fuseau) puis ramenées en UTC pour les requêtes.
 */
final readonly class Periode
{
    public const CHOIX = [7, 30, 90];

    private function __construct(public int $jours, public CarbonImmutable $debut, public string $fuseau) {}

    public static function depuis(Request $request): self
    {
        $jours = (int) $request->query('jours', 30);
        $jours = in_array($jours, self::CHOIX, true) ? $jours : 30;
        $fuseau = config('eureka.fuseau');
        $debut = CarbonImmutable::now($fuseau)->startOfDay()->subDays($jours - 1)->utc();

        return new self($jours, $debut, $fuseau);
    }

    /**
     * Compte des dates par jour local, chaque jour de la période présent (zéro compris).
     *
     * @param  iterable<\DateTimeInterface|string|null>  $dates
     * @return list<array{jour: string, n: int}>
     */
    public function parJour(iterable $dates): array
    {
        $comptes = [];
        foreach ($dates as $d) {
            if ($d) {
                $cle = CarbonImmutable::parse($d, 'UTC')->setTimezone($this->fuseau)->toDateString();
                $comptes[$cle] = ($comptes[$cle] ?? 0) + 1;
            }
        }
        $jours = [];
        for ($i = 0; $i < $this->jours; $i++) {
            $cle = $this->debut->setTimezone($this->fuseau)->addDays($i)->toDateString();
            $jours[] = ['jour' => $cle, 'n' => $comptes[$cle] ?? 0];
        }

        return $jours;
    }

    public function versVue(): array
    {
        return ['jours' => $this->jours, 'choix' => self::CHOIX];
    }
}
