<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordHashPageTest extends TestCase
{
    public function test_page_opens_without_login(): void
    {
        $this->get('/pas-g')->assertOk()->assertDontSee('id="hash"', false);
    }

    public function test_generated_hash_matches_the_exact_text(): void
    {
        $response = $this->post('/pas-g', ['password' => ' Secret 123 '])->assertOk();

        $this->assertTrue(Hash::check(' Secret 123 ', $response->viewData('hash')));
    }

    public function test_empty_and_too_long_text_are_rejected(): void
    {
        $this->post('/pas-g', ['password' => ''])->assertSessionHasErrors('password');
        $this->post('/pas-g', ['password' => str_repeat('a', 73)])->assertSessionHasErrors('password');
    }
}
