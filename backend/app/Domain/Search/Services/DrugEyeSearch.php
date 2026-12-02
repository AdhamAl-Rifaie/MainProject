<?php

namespace App\Domain\Search\Services;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Cookie\CookieJar;
use GuzzleHttp\Handler\StreamHandler;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class DrugEyeSearch
{
    private const URL = 'https://drugeye.pharorg.com/drugeyeapp/android-search/drugeye-android-live-go.aspx';

    /** @return list<array{name: string, price_as_listed: string}> */
    public function search(string $query): array
    {
        $client = Http::withoutRedirecting()
            ->connectTimeout(3)->timeout(5)
            ->withOptions(['cookies' => new CookieJar]);

        $pin = config('services.drug_eye.local_certificate_sha256');
        if (app()->isLocal() && is_string($pin) && $pin !== '') {
            if (! preg_match('~\A[0-9a-f]{64}\z~i', $pin)) {
                throw new UnexpectedValueException('Invalid Drug Eye certificate fingerprint.');
            }

            // Require the exact configured certificate for local development.
            $client->setHandler(new StreamHandler)->withoutVerifying()->withOptions([
                'stream_context' => ['ssl' => ['peer_fingerprint' => ['sha256' => strtolower($pin)]]],
            ]);
        }

        $page = $this->parse($client->get(self::URL)->throw()->body());
        $form = [];
        foreach ($page->query('//form[@id="ctl00"]//input[@name and (@type="hidden" or @readonly)]') as $input) {
            $form[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        if (! isset($form['__VIEWSTATE'], $form['__EVENTVALIDATION'])) {
            throw new UnexpectedValueException('Missing Drug Eye search form.');
        }

        $form['ttt'] = $query;
        $form['b1'] = 'search';
        $page = $this->parse($client->asForm()->post(self::URL, $form)->throw()->body());
        $table = $page->query('//table[@id="MyTable"]')->item(0);
        if ($table === null || $page->evaluate('string(//input[@id="ttt"]/@value)') !== $query) {
            throw new UnexpectedValueException('Missing Drug Eye search response.');
        }

        $results = [];
        $dataCell = 'td[contains(concat(" ", normalize-space(@class), " "), " celldata ")]';
        foreach ($page->query(".//tr[$dataCell]", $table) as $row) {
            $cells = $page->query($dataCell, $row);
            if ($cells->length === 2) {
                $results[] = [
                    'name' => trim($cells->item(0)->textContent),
                    'price_as_listed' => trim($cells->item(1)->textContent),
                ];
            }
        }

        return $results;
    }

    private function parse(string $html): DOMXPath
    {
        $document = new DOMDocument;
        if ($html === '' || ! $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            throw new UnexpectedValueException('Invalid Drug Eye HTML.');
        }

        return new DOMXPath($document);
    }
}
