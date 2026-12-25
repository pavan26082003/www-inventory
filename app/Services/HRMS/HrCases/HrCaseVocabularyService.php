<?php

namespace App\Services\HRMS\HrCases;

/**
 * Authoritative controlled vocabularies for Employee Relations findings,
 * decisions, and corrective actions. Human-readable labels belong in the UI;
 * persisted workflow codes must come from these lists.
 *
 * PHP 7.4 compatible.
 */
class HrCaseVocabularyService
{
    public static function payload(): array
    {
        return array(
            'findings' => self::findingOptions(),
            'decisions' => self::decisionOptions(),
            'actions' => self::actionOptions(),
            'aliases' => array(
                'findings' => self::findingAliases(),
                'decisions' => self::decisionAliases(),
                'actions' => self::actionAliases(),
            ),
        );
    }

    public static function findingOptions(): array
    {
        return array(
            array('value' => 'substantiated', 'label' => 'Substantiated'),
            array('value' => 'partially_substantiated', 'label' => 'Partially substantiated'),
            array('value' => 'unsubstantiated', 'label' => 'Unsubstantiated'),
            array('value' => 'inconclusive', 'label' => 'Inconclusive'),
            array('value' => 'insufficient_evidence', 'label' => 'Insufficient evidence'),
        );
    }

    public static function decisionOptions(): array
    {
        return array(
            array('value' => 'no_action', 'label' => 'No action'),
            array('value' => 'coaching', 'label' => 'Coaching'),
            array('value' => 'mediation', 'label' => 'Mediation'),
            array('value' => 'written_warning', 'label' => 'Written warning'),
            array('value' => 'final_warning', 'label' => 'Final warning'),
            array('value' => 'monitoring', 'label' => 'Monitoring / follow-up'),
            array('value' => 'training', 'label' => 'Training / awareness'),
            array('value' => 'transfer', 'label' => 'Transfer / reassignment'),
            array('value' => 'pip_referral', 'label' => 'Performance improvement plan referral'),
            array('value' => 'separation', 'label' => 'Separation recommended'),
            array('value' => 'termination', 'label' => 'Termination'),
            array('value' => 'dismissal', 'label' => 'Dismissal'),
            array('value' => 'absconding', 'label' => 'Confirmed absconding separation'),
        );
    }

    public static function actionOptions(): array
    {
        return array(
            array('value' => 'coaching', 'label' => 'Coaching'),
            array('value' => 'mediation', 'label' => 'Mediation'),
            array('value' => 'written_warning', 'label' => 'Written warning'),
            array('value' => 'final_warning', 'label' => 'Final warning'),
            array('value' => 'monitoring', 'label' => 'Monitoring / follow-up'),
            array('value' => 'training', 'label' => 'Training / awareness'),
            array('value' => 'transfer', 'label' => 'Transfer / reassignment'),
            array('value' => 'pip_referral', 'label' => 'PIP coordination / referral'),
            array('value' => 'separation', 'label' => 'Separation action'),
            array('value' => 'termination', 'label' => 'Termination action'),
            array('value' => 'dismissal', 'label' => 'Dismissal action'),
            array('value' => 'absconding', 'label' => 'Absconding action'),
            array('value' => 'other_corrective_action', 'label' => 'Other corrective action'),
        );
    }

    public static function normalizeFindingCode($value, bool $strict = true): string
    {
        return self::normalizeAgainst(
            $value,
            self::values(self::findingOptions()),
            self::findingAliases(),
            'finding outcome',
            $strict
        );
    }

    public static function normalizeDecisionCode($value, bool $strict = true): string
    {
        return self::normalizeAgainst(
            $value,
            self::values(self::decisionOptions()),
            self::decisionAliases(),
            'decision outcome',
            $strict
        );
    }

    public static function normalizeActionCode($value, bool $strict = true): string
    {
        $allowed = self::values(self::actionOptions());
        // retention_review is governed by its dedicated workflow and is never shown
        // in the generic corrective-action selector, but remains a valid internal code.
        $allowed[] = 'retention_review';
        return self::normalizeAgainst(
            $value,
            $allowed,
            self::actionAliases(),
            'corrective action',
            $strict
        );
    }

    public static function isSeparationCode($value): bool
    {
        $code = self::normalizeDecisionCode($value, false);
        return in_array($code, array('separation', 'termination', 'dismissal', 'absconding'), true);
    }

    public static function isPipCode($value): bool
    {
        return self::normalizeDecisionCode($value, false) === 'pip_referral';
    }

    /**
     * Storage values that may exist on older records and still need to be
     * recognized by read/readiness logic.
     */
    public static function separationStorageCodes(): array
    {
        return array('separation', 'termination', 'dismissal', 'absconding', 'management_separation');
    }

    public static function pipStorageCodes(): array
    {
        return array('pip_referral', 'pip', 'performance_improvement_plan', 'performance_improvement');
    }

    private static function values(array $options): array
    {
        $values = array();
        foreach ($options as $option) {
            $value = isset($option['value']) ? (string) $option['value'] : '';
            if ($value !== '') {
                $values[] = $value;
            }
        }
        return $values;
    }

    private static function normalizeAgainst($value, array $allowed, array $aliases, string $label, bool $strict): string
    {
        $code = self::code($value);
        if (isset($aliases[$code])) {
            $code = (string) $aliases[$code];
        }
        if (in_array($code, $allowed, true)) {
            return $code;
        }
        if (!$strict) {
            return $code;
        }
        throw new \InvalidArgumentException(
            'Unsupported ' . $label . '. Choose one of the available controlled outcomes.'
        );
    }

    private static function code($value): string
    {
        $code = strtolower(trim((string) $value));
        $code = preg_replace('/[^a-z0-9]+/', '_', $code);
        return trim((string) $code, '_');
    }

    private static function findingAliases(): array
    {
        return array(
            'partially_substantiated_finding' => 'partially_substantiated',
            'not_substantiated' => 'unsubstantiated',
            'not_proven' => 'unsubstantiated',
            'insufficient_evidence_to_conclude' => 'insufficient_evidence',
        );
    }

    private static function decisionAliases(): array
    {
        return array(
            'warning' => 'written_warning',
            'written_warning_action' => 'written_warning',
            'final_warning_action' => 'final_warning',
            'pip' => 'pip_referral',
            'pip_recommended' => 'pip_referral',
            'performance_improvement' => 'pip_referral',
            'performance_improvement_plan' => 'pip_referral',
            'performance_improvement_plan_referral' => 'pip_referral',
            'management_separation' => 'separation',
            'separate' => 'separation',
            'separation_recommended' => 'separation',
            'terminate' => 'termination',
            'terminate_employment' => 'termination',
            'termination_recommended' => 'termination',
            'dismiss' => 'dismissal',
            'dismiss_employee' => 'dismissal',
            'dismissal_recommended' => 'dismissal',
            'confirmed_absconding' => 'absconding',
            'confirmed_absconding_separation' => 'absconding',
            'absconding_confirmed' => 'absconding',
            'noaction' => 'no_action',
        );
    }

    private static function actionAliases(): array
    {
        return array(
            'warning' => 'written_warning',
            'written_warning_action' => 'written_warning',
            'final_warning_action' => 'final_warning',
            'pip' => 'pip_referral',
            'pip_recommended' => 'pip_referral',
            'performance_improvement' => 'pip_referral',
            'performance_improvement_plan' => 'pip_referral',
            'performance_improvement_plan_referral' => 'pip_referral',
            'management_separation' => 'separation',
            'separate' => 'separation',
            'separation_recommended' => 'separation',
            'terminate' => 'termination',
            'terminate_employment' => 'termination',
            'termination_recommended' => 'termination',
            'dismiss' => 'dismissal',
            'dismiss_employee' => 'dismissal',
            'dismissal_recommended' => 'dismissal',
            'confirmed_absconding' => 'absconding',
            'confirmed_absconding_separation' => 'absconding',
            'absconding_confirmed' => 'absconding',
            'other' => 'other_corrective_action',
        );
    }
}
