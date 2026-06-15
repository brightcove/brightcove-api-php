<?php

declare(strict_types=1);

namespace Brightcove\Tests\Query;

use Brightcove\Query\QueryBuilder;
use Brightcove\Tests\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;

final class QueryBuilderTest extends ApiTestCase
{
    #[Test]
    public function simpleFieldValueProducesCorrectString(): void
    {
        $result = QueryBuilder::parse([['name' => 'gossip']]);

        $this->assertSame('name:gossip', $result);
    }

    #[Test]
    public function stringTermPassedThrough(): void
    {
        $result = QueryBuilder::parse(['my-search-term']);

        $this->assertSame('my-search-term', $result);
    }

    #[Test]
    public function multipleFieldsInOneTerm(): void
    {
        $result = QueryBuilder::parse([['name' => 'test', 'tags' => 'sports']]);

        $this->assertStringContainsString('name:test', $result);
        $this->assertStringContainsString('tags:sports', $result);
    }

    #[Test]
    public function notOperatorPrependsMinus(): void
    {
        $result = QueryBuilder::parse(['NOT', ['tags' => 'bar']]);

        $this->assertSame('-tags:bar', $result);
    }

    #[Test]
    public function andOperatorPrependsPlus(): void
    {
        // AND placed AFTER a term applies to preceding term
        $result = QueryBuilder::parse([['name' => 'gossip'], 'AND']);

        $this->assertSame('+name:gossip', $result);
    }

    #[Test]
    public function andOperatorBeforeTermAppliesPlus(): void
    {
        // AND placed BEFORE a term applies to following term
        $result = QueryBuilder::parse(['AND', ['name' => 'gossip']]);

        $this->assertSame('+name:gossip', $result);
    }

    #[Test]
    public function dateRangeWithDateTimeObjects(): void
    {
        $from   = new \DateTimeImmutable('2010-08-01T00:00:00+00:00');
        $to     = new \DateTimeImmutable('2010-10-08T00:00:00+00:00');
        $result = QueryBuilder::parse([['updated_at' => [$from, $to]]]);

        $this->assertStringContainsString('updated_at:', $result);
        $this->assertStringContainsString('..', $result);
        $this->assertStringContainsString('2010-08-01', $result);
        $this->assertStringContainsString('2010-10-08', $result);
    }

    #[Test]
    public function dateRangeWithStringDates(): void
    {
        $result = QueryBuilder::parse([['created_at' => ['2023-01-01', '2023-12-31']]]);

        $this->assertSame('created_at:2023-01-01..2023-12-31', $result);
    }

    #[Test]
    public function nonDateFieldTreatedAsPlainString(): void
    {
        $result = QueryBuilder::parse([['name' => 'hello world']]);

        $this->assertSame('name:hello world', $result);
    }

    #[Test]
    public function complexQueryCombiningMultipleTerms(): void
    {
        $from   = new \DateTimeImmutable('2010-08-01T00:00:00Z');
        $to     = new \DateTimeImmutable('2010-10-08T00:00:00Z');

        $result = QueryBuilder::parse([
            'NOT', ['tags' => 'bar'],
                   ['name' => 'gossip'],
            'AND', ['updated_at' => [$from, $to]],
        ]);

        $this->assertStringContainsString('-tags:bar', $result);
        $this->assertStringContainsString('name:gossip', $result);
        $this->assertStringContainsString('+updated_at:', $result);
    }

    #[Test]
    public function booleanKeywordsAreNotIncludedInOutput(): void
    {
        $result = QueryBuilder::parse(['AND', ['name' => 'test'], 'NOT']);

        $this->assertStringNotContainsString('AND', $result);
        $this->assertStringNotContainsString('NOT', $result);
    }

    #[Test]
    public function emptyArrayReturnsEmptyString(): void
    {
        $result = QueryBuilder::parse([]);

        $this->assertSame('', $result);
    }
}
