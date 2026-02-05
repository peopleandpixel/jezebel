<?php

namespace Jezebel\Infrastructure\Validation;

interface ValidatorInterface
{
    /**
     * @param array $data
     * @param array $rules
     * @return array Array of error messages, empty if valid
     */
    public function validate(array $data, array $rules): array;
}
