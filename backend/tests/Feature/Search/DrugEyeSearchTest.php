<?php

namespace Tests\Feature\Search;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DrugEyeSearchTest extends TestCase
{
    public function test_it_posts_the_search_and_parses_the_upstream_result_rows(): void
    {
        Http::fakeSequence()
            ->push('<form id="ctl00"><input type="hidden" name="__VIEWSTATE" value="state"><input type="hidden" name="__EVENTVALIDATION" value="event"></form>')
            ->push('<input id="ttt" value="بانادول"><table id="MyTable"><tr><td class="celldata mitrfont">Panadol &amp; Co</td><td class="celldata">46</td></tr><tr><td><table><tr><td>alternatives</td></tr></table></td></tr></table>');

        $this->getJson('/api/v1/catalog/drug-eye-search?q='.rawurlencode('بانادول'))
            ->assertOk()
            ->assertExactJson(['data' => [['name' => 'Panadol & Co', 'price_as_listed' => '46']]]);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request['ttt'] === 'بانادول'
            && $request['b1'] === 'search'
            && $request['__VIEWSTATE'] === 'state'
            && $request['__EVENTVALIDATION'] === 'event');
    }

    public function test_it_rejects_an_invalid_query_without_calling_upstream(): void
    {
        Http::fake();

        $this->getJson('/api/v1/catalog/drug-eye-search?q=P')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        Http::assertNothingSent();
    }

    public function test_it_reports_an_upstream_failure(): void
    {
        Http::fakeSequence()->pushStatus(503);

        $this->getJson('/api/v1/catalog/drug-eye-search?q=Panadol')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Drug Eye search is temporarily unavailable.');
    }
}
