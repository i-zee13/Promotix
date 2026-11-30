<?php

namespace Tests\Unit;

use App\Support\TransparentClickTracker;
use Illuminate\Http\Request;
use Tests\TestCase;

class TransparentClickTrackerTest extends TestCase
{
    public function test_mint_id_uses_cxtrk_prefix(): void
    {
        $id = TransparentClickTracker::mintId();

        $this->assertMatchesRegularExpression('/^CXTRK_[A-F0-9]{16}$/', $id);
    }

    public function test_landing_url_requires_redirect_and_matching_aliases(): void
    {
        $ok = Request::create('/click?redirect=https://a.example/x&final_url=https://a.example/x', 'GET');
        $this->assertSame('https://a.example/x', TransparentClickTracker::landingUrl($ok));

        $conflict = Request::create('/click?redirect=https://a.example/x&final_url=https://b.example/y', 'GET');
        $this->assertSame('', TransparentClickTracker::landingUrl($conflict));

        $aliasOnly = Request::create('/click?final_url=https://a.example/x', 'GET');
        $this->assertSame('', TransparentClickTracker::landingUrl($aliasOnly));
    }

    public function test_landing_url_rejects_duplicate_redirect_keys(): void
    {
        $dup = Request::create(
            '/click?redirect='.rawurlencode('https://a.example/1')
            .'&redirect='.rawurlencode('https://a.example/1'),
            'GET'
        );
        $this->assertSame('', TransparentClickTracker::landingUrl($dup));

        $mixedCase = Request::create(
            '/click?redirect='.rawurlencode('https://a.example/1')
            .'&Redirect='.rawurlencode('https://a.example/2'),
            'GET'
        );
        $this->assertSame('', TransparentClickTracker::landingUrl($mixedCase));
    }

    public function test_landing_url_rejects_encoded_duplicate_and_array_style(): void
    {
        $encoded = Request::create(
            '/click?redirect='.rawurlencode('https://a.example/1')
            .'&%72edirect='.rawurlencode('https://a.example/2'),
            'GET'
        );
        $this->assertSame('', TransparentClickTracker::landingUrl($encoded));

        $arrayStyle = Request::create(
            '/click?redirect[]='.rawurlencode('https://a.example/1'),
            'GET'
        );
        $this->assertSame('', TransparentClickTracker::landingUrl($arrayStyle));
    }

    public function test_landing_url_rejects_non_scalar_redirect(): void
    {
        $request = Request::create('/click', 'GET', ['redirect' => ['https://a.example/1']]);
        $request->server->set('QUERY_STRING', 'redirect[0]=https://a.example/1');
        $this->assertSame('', TransparentClickTracker::landingUrl($request));
    }

    public function test_cxtrk_is_read_from_landing_url(): void
    {
        $id = TransparentClickTracker::cxtrkFromPayload([
            'url' => 'https://site.example/lp?gclid=x&cxtrk=CXTRK_AABBCCDDEEFF0011',
        ]);

        $this->assertSame('CXTRK_AABBCCDDEEFF0011', $id);
    }

    public function test_cxtrk_reads_encoded_key_from_landing_url(): void
    {
        $id = TransparentClickTracker::cxtrkFromPayload([
            'url' => 'https://site.example/lp?%63xtrk=CXTRK_AABBCCDDEEFF0011',
        ]);

        $this->assertSame('CXTRK_AABBCCDDEEFF0011', $id);
    }

    public function test_click_id_prefers_gclid(): void
    {
        $parsed = TransparentClickTracker::clickIdFromParams([
            'gclid' => 'G1',
            'gbraid' => 'B1',
        ]);

        $this->assertSame(['click_id' => 'G1', 'click_id_type' => 'gclid'], $parsed);
    }

    public function test_registry_keys_cover_complete_disclosure_set(): void
    {
        $this->assertSame([
            'cx_account',
            'cx_campaign',
            'cx_adgroup',
            'cx_creative',
            'cx_keyword',
            'cx_device',
            'cx_network',
            'cx_matchtype',
            'cx_placement',
        ], TransparentClickTracker::REGISTRY_KEYS);
    }
}
