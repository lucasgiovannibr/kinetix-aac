<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * As migrations do Canary rodam uma vez por processo no SQLite em memória; incluir a conexão `canary`
     * mantém esse banco entre os testes e desfaz os dados de cada teste (rollback).
     */
    protected array $connectionsToTransact = [null, 'canary'];
}
