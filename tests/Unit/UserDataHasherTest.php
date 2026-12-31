<?php

namespace Tests\Unit;

use App\Tracking\UserDataHasher;
use PHPUnit\Framework\TestCase;

/**
 * Pure unit tests for Meta advanced-matching hashing.
 * No Laravel boot required: normalisation must be exact, or Meta
 * cannot match the hashed email/phone to a user.
 */
class UserDataHasherTest extends TestCase
{
    public function test_email_is_trimmed_lowercased_and_sha256_hashed(): void
    {
        $this->assertSame(
            hash('sha256', 'customer@example.com'),
            UserDataHasher::email('  Customer@Example.COM ')
        );
    }

    public function test_empty_email_and_phone_hash_to_null(): void
    {
        $this->assertNull(UserDataHasher::email(null));
        $this->assertNull(UserDataHasher::email('   '));
        $this->assertNull(UserDataHasher::phone(null));
        $this->assertNull(UserDataHasher::phone(''));
    }

    public function test_bangladeshi_local_phone_gets_country_code_before_hashing(): void
    {
        $this->assertSame(
            hash('sha256', '8801712345678'),
            UserDataHasher::phone('01712-345678')
        );
        $this->assertSame(
            hash('sha256', '8801712345678'),
            UserDataHasher::phone('+880 1712 345678')
        );
    }

    public function test_normalise_phone_returns_digits_with_country_code(): void
    {
        $this->assertSame('8801712345678', UserDataHasher::normalisePhone('01712 345678'));
        $this->assertSame('8801712345678', UserDataHasher::normalisePhone('+8801712345678'));
        $this->assertNull(UserDataHasher::normalisePhone(null));
    }
}
