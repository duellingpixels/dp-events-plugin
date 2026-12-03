<?php

declare(strict_types=1);

namespace DpEvents\Registration;

defined('ABSPATH') || exit;

final class FieldValidator
{
    /**
     * @param list<array{key:string,label:string,type:string,required:bool,options:list<string>}> $questions
     * @param array<string,mixed> $input
     * @return array{0:array<string,string>,1:array<string,string>} [answers, errors]
     */
    public static function validate(array $questions, array $input): array
    {
        $answers = [];
        $errors = [];

        foreach ($questions as $question) {
            $key = $question['key'];
            $raw = isset($input[$key]) ? trim((string) $input[$key]) : '';

            if ($raw === '') {
                if ($question['required']) {
                    $errors[$key] = sprintf('%s is required.', $question['label']);
                }
                continue;
            }

            if (in_array($question['type'], ['select', 'radio'], true) && !in_array($raw, $question['options'], true)) {
                $errors[$key] = sprintf('%s has an invalid value.', $question['label']);
                continue;
            }

            $answers[$key] = $raw;
        }

        return [$errors === [] ? $answers : [], $errors];
    }
}
