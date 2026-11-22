<?php
namespace App\Modules\DataManagement\Operations;

class OperationException extends \RuntimeException
{
    public function __construct(public string $reason, string $message, public ?string $entity = null)
    {
        parent::__construct($message);
    }
}
