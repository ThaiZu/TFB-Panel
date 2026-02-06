<?php
namespace App\User\Services\Benchmark;

use App\User\Repositories\Benchmark\CompetitorRepository;

class CompetitorService
{

    public function __construct(
        private CompetitorRepository $competitorRepository
    )
    { }

    public function getByShop($include = [])
    {
        return $this->competitorRepository->getByShop(\GlobalRegistry::get('user')->getIdShop(), $include);
    }

    public function insert($data)
    {
        return $this->competitorRepository->insert(\GlobalRegistry::get('user')->getIdShop(), $data);
    }

    public function update($id, $data)
    {
        return $this->competitorRepository->patch(\GlobalRegistry::get('user')->getIdShop(), $id, $data);
    }

    public function delete($id)
    {
        return $this->competitorRepository->delete(\GlobalRegistry::get('user')->getIdShop(), $id);
    }

    public function getById($competitorId, $include = [])
    {
        return $this->competitorRepository->getById(\GlobalRegistry::get('user')->getIdShop(), $competitorId, $include);
    }

    public function fillCompetitorData($competitors)
    {
        $today = new \DateTimeImmutable('today');

        foreach ($competitors as $c) {
            $obs = $c->getObservations() ?? [];
            $c->setObservationsCount(count($obs));

            $last = null; // DateTimeImmutable|null
            foreach ($obs as $o) {
                $d = $o->getObservedAt(); // 'YYYY-MM-DD' lub null
                if (!$d) continue;

                $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $d) ?: null;
                if (!$dt) continue;

                if ($last === null || $dt > $last) {
                    $last = $dt;
                }
            }

            $c->setLastObservedAt($last ? $last->format('Y-m-d') : null);

            if ($last) {
                $days = (int)$today->diff($last)->format('%r%a');
                $c->setDaysSinceLastObservation(abs($days));
            } else {
                $c->setDaysSinceLastObservation(null);
            }
        }

        return $competitors;
    }
}
