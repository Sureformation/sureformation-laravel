<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Tests;

use PHPUnit\Framework\AssertionFailedError;
use Sureformation\Exception\ConflictException;
use Sureformation\Laravel\Facades\Sureformation;
use Sureformation\Laravel\Testing\SureformationFake;

class FakeTest extends TestCase
{
    public function test_fake_returns_queued_responses_and_records_requests(): void
    {
        $fake = Sureformation::fake([['id' => 'frm_1', 'status' => 'draft'], ['id' => 'frm_1', 'status' => 'submitted']]);

        $formation = Sureformation::formations()->create(['market' => 'uk', 'package' => 'basic', 'company_name' => 'Acme Ltd', 'external_reference' => 'ORDER-1']);
        $submitted = Sureformation::formations()->submit($formation->id);

        $this->assertSame('draft', $formation->status);
        $this->assertSame('submitted', $submitted->status);

        $fake->assertSentCount(2);
        $fake->assertSent(fn ($r) => $r->getMethod() === 'POST' && str_ends_with($r->getUri()->getPath(), '/formations')
            && SureformationFake::json($r)['external_reference'] === 'ORDER-1' && $r->hasHeader('Idempotency-Key'));
        $fake->assertSent(fn ($r) => $r->getMethod() === 'POST', 2);
        $fake->assertNotSent(fn ($r) => $r->getMethod() === 'DELETE');
    }

    public function test_the_fake_covers_the_irish_signature_calls(): void
    {
        $fake = Sureformation::fake([
            ['formation_id' => 'frm_1', 'status' => 'pending'],
            SureformationFake::problem(409, 'signatures_not_requested', 'Not requested.'),
            ['id' => 'doc_1'],
        ]);

        $this->assertSame('pending', Sureformation::formations()->signatures('frm_1')->status);

        try {
            Sureformation::formations()->signatures('frm_2');
            $this->fail('Expected ConflictException');
        } catch (ConflictException $e) {
            $this->assertSame('signatures_not_requested', $e->errorCode);
        }

        Sureformation::companies()->uploadDocument('cmp_1', 'minutes', ['contents' => 'pdf', 'filename' => 'm.pdf']);

        $fake->assertSent(fn ($r) => str_ends_with($r->getUri()->getPath(), '/formations/frm_1/signatures'));
        $fake->assertSent(fn ($r) => $r->getMethod() === 'POST' && str_ends_with($r->getUri()->getPath(), '/companies/cmp_1/documents') && $r->hasHeader('Idempotency-Key'));
    }

    public function test_the_fake_is_also_what_the_container_resolves(): void
    {
        $fake = Sureformation::fake([['id' => 'ptn_1']]);

        $this->app->make('sureformation')->partner->retrieve();

        $fake->assertSentCount(1);
    }

    public function test_assert_nothing_sent_and_a_failing_assert_sent(): void
    {
        $fake = Sureformation::fake();
        $fake->assertNothingSent();

        $this->expectException(AssertionFailedError::class);
        $fake->assertSent(fn ($r) => true);
    }

    public function test_problems_and_an_empty_queue(): void
    {
        $fake = Sureformation::fake([SureformationFake::problem(409, 'formation_not_editable', 'This formation cannot be changed now.')]);

        try {
            Sureformation::formations()->update('frm_1', ['metadata' => ['a' => 1]]);
            $this->fail('Expected a ConflictException.');
        } catch (ConflictException $e) {
            $this->assertSame('formation_not_editable', $e->errorCode);
        }

        $this->assertNull(Sureformation::formations()->retrieve('frm_x')->id);
        $fake->assertSentCount(2);
    }
}
