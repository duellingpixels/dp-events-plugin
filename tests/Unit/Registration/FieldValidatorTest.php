<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Registration;

use DpEvents\Registration\FieldValidator;
use PHPUnit\Framework\TestCase;

final class FieldValidatorTest extends TestCase
{
    /** @return list<array{key:string,label:string,type:string,required:bool,options:list<string>}> */
    private function questions(): array
    {
        return [
            ['key' => 'diet', 'label' => 'Diet', 'type' => 'text', 'required' => true, 'options' => []],
            ['key' => 'size', 'label' => 'Size', 'type' => 'select', 'required' => false, 'options' => ['S', 'M', 'L']],
        ];
    }

    public function test_missing_required_field_is_error(): void
    {
        [$answers, $errors] = FieldValidator::validate($this->questions(), ['size' => 'M']);
        self::assertArrayHasKey('diet', $errors);
        self::assertSame([], $answers);
    }

    public function test_select_must_be_in_options(): void
    {
        [, $errors] = FieldValidator::validate($this->questions(), ['diet' => 'none', 'size' => 'XL']);
        self::assertArrayHasKey('size', $errors);
    }

    public function test_valid_input_returns_sanitised_answers(): void
    {
        [$answers, $errors] = FieldValidator::validate($this->questions(), ['diet' => '  Vegan ', 'size' => 'M']);
        self::assertSame([], $errors);
        self::assertSame('Vegan', $answers['diet']);
        self::assertSame('M', $answers['size']);
    }
}
