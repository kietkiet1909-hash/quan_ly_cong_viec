<?php
namespace App\Core;

class HttpException extends \RuntimeException
{
    public int $status;
    public array $errors;

    public function __construct(int $status, string $message = '', array $errors = [])
    {
        parent::__construct($message, $status);
        $this->status = $status;
        $this->errors = $errors;
    }
}
