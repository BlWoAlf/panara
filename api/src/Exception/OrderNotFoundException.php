<?php

namespace App\Exception;

final class OrderNotFoundException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Заявка не найдена.');
    }
}
