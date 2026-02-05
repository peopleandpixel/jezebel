<?php

namespace Jezebel\Tests\Infrastructure\Validation;

use Jezebel\Infrastructure\Validation\ValidationService;
use PHPUnit\Framework\TestCase;

class ValidationServiceTest extends TestCase
{
    private ValidationService $validator;

    protected function setUp(): void
    {
        $this->validator = new ValidationService();
    }

    public function testRequired(): void
    {
        $data = ['name' => ''];
        $rules = ['name' => 'required'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertArrayHasKey('name', $errors);
        $this->assertEquals('The name field is required.', $errors['name'][0]);

        $data = ['name' => 'John'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testNumeric(): void
    {
        $data = ['age' => 'abc'];
        $rules = ['age' => 'numeric'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertArrayHasKey('age', $errors);

        $data = ['age' => '25'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testMin(): void
    {
        $data = ['password' => '123'];
        $rules = ['password' => 'min:6'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertArrayHasKey('password', $errors);

        $data = ['password' => '123456'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testMax(): void
    {
        $data = ['username' => 'toolongusername'];
        $rules = ['username' => 'max:10'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertArrayHasKey('username', $errors);

        $data = ['username' => 'short'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testEmail(): void
    {
        $data = ['email' => 'invalid-email'];
        $rules = ['email' => 'email'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertArrayHasKey('email', $errors);

        $data = ['email' => 'test@example.com'];
        $errors = $this->validator->validate($data, $rules);
        $this->assertEmpty($errors);
    }

    public function testMultipleRules(): void
    {
        $data = [
            'username' => '',
            'email' => 'not-an-email'
        ];
        $rules = [
            'username' => 'required|min:3',
            'email' => 'required|email'
        ];
        $errors = $this->validator->validate($data, $rules);
        
        $this->assertCount(2, $errors);
        $this->assertCount(1, $errors['username']);
        $this->assertCount(1, $errors['email']);
    }
}
