<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Testing;

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Assert;
use Psr\Http\Message\RequestInterface;
use Sureformation\SureformationClient;
use Throwable;

/**
 * A real SureformationClient whose HTTP layer is a queue of canned responses that records every request.
 * Create it with Sureformation::fake([...]). When the queue is empty, calls get an empty 200 {"data": []}.
 */
class SureformationFake
{
    /** @var list<array{request: RequestInterface, response: Response|null}> */
    private array $history = [];

    /** @var list<mixed> */
    private array $queue;

    private SureformationClient $client;

    /**
     * @param  list<mixed>  $responses  An array (200 with that "data"), a Guzzle Response, or a Throwable to throw.
     */
    public function __construct(array $responses = [])
    {
        $this->queue = array_values($responses);

        $stack = new HandlerStack(function (RequestInterface $request, array $options) {
            $next = $this->queue === [] ? [] : array_shift($this->queue);

            if ($next instanceof Throwable) {
                return Create::rejectionFor($next);
            }

            return Create::promiseFor($next instanceof Response ? $next : self::response(['data' => $next]));
        });
        $stack->push(Middleware::history($this->history));

        $this->client = new SureformationClient('sf_test_fake', [
            'handler' => $stack,
            'max_retries' => 0,
            'sleep' => static function (float $seconds): void {},
        ]);
    }

    public function client(): SureformationClient
    {
        return $this->client;
    }

    /**
     * A raw JSON response, for example errors or a body with "meta":
     * SureformationFake::problem(409, 'formation_not_editable', 'This formation cannot be changed now.').
     *
     * @param  array<string, mixed>  $body
     */
    public static function response(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body));
    }

    /**
     * An RFC 7807 problem response, to fake an API error:
     * SureformationFake::problem(422, 'formation_not_ready', 'Not ready.').
     *
     * @param  array<string, mixed>  $extra  For example ['errors' => ['company_name' => ['Required.']]].
     */
    public static function problem(int $status, string $code, string $title, ?string $detail = null, array $extra = []): Response
    {
        $body = array_filter(['type' => 'https://developers.sureformation.co.uk/errors#'.$code, 'code' => $code, 'title' => $title, 'status' => $status, 'detail' => $detail, 'request_id' => 'req_fake'], static fn ($v) => $v !== null) + $extra;

        return new Response($status, ['Content-Type' => 'application/problem+json'], (string) json_encode($body));
    }

    /**
     * @return list<RequestInterface>
     */
    public function recorded(): array
    {
        return array_map(static fn (array $entry) => $entry['request'], $this->history);
    }

    /** The decoded JSON body of a recorded request. */
    public static function json(RequestInterface $request): array
    {
        $decoded = json_decode((string) $request->getBody(), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  callable(RequestInterface): bool  $callback
     */
    public function assertSent(callable $callback, ?int $times = null): void
    {
        $count = count(array_filter($this->recorded(), $callback));

        if ($times === null) {
            Assert::assertGreaterThan(0, $count, 'No matching Sureformation request was sent.');
        } else {
            Assert::assertSame($times, $count, "Expected {$times} matching Sureformation requests, {$count} were sent.");
        }
    }

    /**
     * @param  callable(RequestInterface): bool  $callback
     */
    public function assertNotSent(callable $callback): void
    {
        Assert::assertCount(0, array_filter($this->recorded(), $callback), 'A matching Sureformation request was sent.');
    }

    public function assertSentCount(int $count): void
    {
        Assert::assertCount($count, $this->history, 'Unexpected number of Sureformation requests.');
    }

    public function assertNothingSent(): void
    {
        $this->assertSentCount(0);
    }
}
