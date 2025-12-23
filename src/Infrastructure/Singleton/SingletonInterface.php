<?php

namespace Jezebel\Infrastructure\Singleton;

interface SingletonInterface
{
    public static function getInstance(array $config = []) : self;
}