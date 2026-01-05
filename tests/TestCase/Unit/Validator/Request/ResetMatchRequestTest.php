<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\ResetMatchRequest;
use Cake\TestSuite\TestCase;

class ResetMatchRequestTest extends TestCase
{
    private ResetMatchRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ResetMatchRequest();
    }

    public function testValidateWithClearRoundsTrue(): void
    {
        $data = ['clear_rounds' => true];

        $result = $this->validator->validate($data);

        $this->assertEquals(['clear_rounds' => true], $result);
    }

    public function testValidateWithClearRoundsFalse(): void
    {
        $data = ['clear_rounds' => false];

        $result = $this->validator->validate($data);

        $this->assertEquals(['clear_rounds' => false], $result);
    }

    public function testValidateThrowsExceptionForStringTrue(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['clear_rounds' => 'true'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForStringFalse(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['clear_rounds' => 'false'];

        $this->validator->validate($data);
    }

    public function testValidateWithClearRoundsAs1(): void
    {
        $data = ['clear_rounds' => 1];

        $result = $this->validator->validate($data);

        $this->assertEquals(['clear_rounds' => 1], $result);
    }

    public function testValidateWithClearRoundsAs0(): void
    {
        $data = ['clear_rounds' => 0];

        $result = $this->validator->validate($data);

        $this->assertEquals(['clear_rounds' => 0], $result);
    }

    public function testValidateWithEmptyData(): void
    {
        $data = [];

        $result = $this->validator->validate($data);

        // Transform includes default value for clear_rounds
        $this->assertEquals(['clear_rounds' => false], $result);
    }

    public function testValidateThrowsExceptionForInvalidClearRounds(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['clear_rounds' => 'invalid'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForArrayClearRounds(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['clear_rounds' => []];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForObjectClearRounds(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['clear_rounds' => new \stdClass()];

        $this->validator->validate($data);
    }
}
