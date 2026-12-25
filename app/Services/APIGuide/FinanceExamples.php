<?php

namespace App\Services\APIGuide;

/**
 * Finance guide examples were removed with the Finance application.
 * Callers keep working and show no finance sample payload.
 */
class FinanceExamples
{
    public static function isGuidePage($endpointId)
    {
        unset($endpointId);
        return false;
    }

    public static function usesSimulator($endpointId)
    {
        unset($endpointId);
        return false;
    }

    public static function exampleJson($endpointId)
    {
        unset($endpointId);
        return '';
    }

    public static function requestJson($endpointId)
    {
        unset($endpointId);
        return '';
    }

    public static function successStatus($endpointId)
    {
        unset($endpointId);
        return 200;
    }

    public static function isMultiple($endpointId)
    {
        unset($endpointId);
        return false;
    }
}
