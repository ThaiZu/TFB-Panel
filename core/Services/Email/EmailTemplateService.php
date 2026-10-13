<?php

namespace App\User\Core\Services\Email;

use App\User\Exceptions\DataNotFoundException;

class EmailTemplateService
{
    private EmailTemplateRepository $emailTemplateRepository;

    /**
     * @param EmailTemplateRepository $emailTemplateRepository
     */
    public function __construct(\App\User\Core\Services\Email\EmailTemplateRepository $emailTemplateRepository)
    {
        $this->emailTemplateRepository = $emailTemplateRepository;
    }

    public function getByType($emailType, string $locale = 'fr')
    {
        return $this->emailTemplateRepository->getByType(\GlobalRegistry::get('user')->getIdShop(), $emailType, $locale);
    }

    public function patch($id, $data)
    {
        return $this->emailTemplateRepository->patch($id, $data);
    }

}
