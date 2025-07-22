<?php

namespace App\User\Core\Services\Email;

use App\User\Exceptions\DataNotFoundException;

class EmailTemplateService
{

    /**
     * @param EmailTemplateRepository $emailTemplateRepository
     */
    public function __construct(\App\User\Core\Services\Email\EmailTemplateRepository $emailTemplateRepository)
    {
        $this->emailTemplateRepository = $emailTemplateRepository;
    }

    public function getByType($emailType)
    {
        return $this->emailTemplateRepository->getByType(\GlobalRegistry::get('user')->getIdShop(), $emailType);
    }

    public function patch($id, $data)
    {
        return $this->emailTemplateRepository->patch($id, $data);
    }

}