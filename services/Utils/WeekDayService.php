<?php
namespace App\User\Services;


use App\User\Repositories\WeekDayRepository;

class WeekDayService {
    private $weekDayRepository;

    public function __construct(WeekDayRepository $weekDayRepository) {
        $this->weekDayRepository = $weekDayRepository;
    }

    public function getAll() {
        return $this->weekDayRepository->getAll();
    }


}