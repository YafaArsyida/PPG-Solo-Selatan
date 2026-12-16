<?php

namespace Tests\Unit;

use App\Services\UsernameGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsernameGeneratorTest extends TestCase
{
    use DatabaseTransactions;

    private function currentSequenceValue(): int
    {
        return (int) (DB::table('ms_sequence')
            ->where('name', UsernameGenerator::SEQUENCE_NAME)
            ->value('value') ?? 0);
    }

    public function test_generates_sequential_gnr_usernames_from_sequence(): void
    {
        $before = $this->currentSequenceValue();
        $generator = new UsernameGenerator();

        $first = $generator->next();
        $second = $generator->next();

        $this->assertSame(UsernameGenerator::format($before + 1), $first);
        $this->assertSame(UsernameGenerator::format($before + 2), $second);
        $this->assertMatchesRegularExpression('/^GNR\d{4,}$/', $first);
        $this->assertSame($before + 2, $this->currentSequenceValue());
    }

    public function test_reserve_returns_unique_contiguous_block(): void
    {
        $before = $this->currentSequenceValue();
        $generator = new UsernameGenerator();

        $usernames = $generator->reserve(5);

        $this->assertCount(5, $usernames);
        $this->assertSame($usernames, array_values(array_unique($usernames)));
        $this->assertSame(UsernameGenerator::format($before + 1), $usernames[0]);
        $this->assertSame(UsernameGenerator::format($before + 5), $usernames[4]);
        $this->assertSame($before + 5, $this->currentSequenceValue());
    }

    public function test_sequence_value_is_used_instead_of_user_count(): void
    {
        DB::table('ms_sequence')
            ->where('name', UsernameGenerator::SEQUENCE_NAME)
            ->update(['value' => 500]);

        $generator = new UsernameGenerator();

        $this->assertSame('GNR0501', $generator->next());
        $this->assertSame('GNR0501', UsernameGenerator::format(501));
        $this->assertSame('GNR10000', UsernameGenerator::format(10000));
    }

    public function test_repeated_reservations_never_repeat_values(): void
    {
        $generator = new UsernameGenerator();
        $all = [];

        for ($i = 0; $i < 10; $i++) {
            $all = array_merge($all, $generator->reserve(3));
        }

        $this->assertCount(30, $all);
        $this->assertCount(30, array_unique($all));
    }
}
