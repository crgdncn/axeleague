<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Validator\Request;

use App\Exception\ValidationException;
use App\Validator\Request\GetMatchesRequest;
use Cake\TestSuite\TestCase;

class GetMatchesRequestTest extends TestCase
{
    private GetMatchesRequest $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new GetMatchesRequest();
    }

    public function testValidateWithValidLeagueId(): void
    {
        $data = ['league_id' => '5'];

        $result = $this->validator->validate($data);

        $this->assertIsInt($result['league_id']);
        $this->assertEquals(5, $result['league_id']);
        $this->assertNull($result['week_id']);
    }

    public function testValidateWithValidWeekId(): void
    {
        $data = ['week_id' => '10'];

        $result = $this->validator->validate($data);

        $this->assertNull($result['league_id']);
        $this->assertIsInt($result['week_id']);
        $this->assertEquals(10, $result['week_id']);
    }

    public function testValidateWithBothParameters(): void
    {
        $data = [
            'league_id' => '5',
            'week_id' => '10',
        ];

        $result = $this->validator->validate($data);

        $this->assertIsInt($result['league_id']);
        $this->assertEquals(5, $result['league_id']);
        $this->assertIsInt($result['week_id']);
        $this->assertEquals(10, $result['week_id']);
    }

    public function testValidateWithEmptyParameters(): void
    {
        $data = [];

        $result = $this->validator->validate($data);

        $this->assertNull($result['league_id']);
        $this->assertNull($result['week_id']);
    }

    public function testValidateThrowsExceptionForInvalidLeagueId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['league_id' => 'invalid'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForNegativeLeagueId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['league_id' => '-1'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForZeroLeagueId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['league_id' => '0'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForInvalidWeekId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['week_id' => 'invalid'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForNegativeWeekId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['week_id' => '-1'];

        $this->validator->validate($data);
    }

    public function testValidateThrowsExceptionForZeroWeekId(): void
    {
        $this->expectException(ValidationException::class);

        $data = ['week_id' => '0'];

        $this->validator->validate($data);
    }
}
