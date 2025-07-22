<?php
namespace App\User\Core;


use GlobalRegistry;

class UserHeaderProvider
{
    public function getLanguage()
    {
        return GlobalRegistry::get('lang_code');
    }
}