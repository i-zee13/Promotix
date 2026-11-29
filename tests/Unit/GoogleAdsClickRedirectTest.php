<?php

namespace Tests\Unit;

use App\Support\GoogleAdsClickRedirect;
use Illuminate\Http\Request;
use Tests\TestCase;

class GoogleAdsClickRedirectTest extends TestCase
{
    public function test_tracking_template_matches_google_doc_shape(): void
    {
        $url = GoogleAdsClickRedirect::trackingTemplateUrl('https://app.promotix.test');

        $this->assertSame('https://app.promotix.test/click?redirect={lpurl}', $url);
    }

    public function test_build_redirect_appends_only_cxtrk(): void
    {
        $landing = 'https://insuranceforme.online/conventional/?gclid=KEEP_ME';
        $redirect = GoogleAdsClickRedirect::buildRedirectUrl($landing, [
            'cxtrk' => 'CXTRK_0123456789ABCDEF',
            'gclid' => 'OUTER_GCLID',
            'keyword' => 'insurance quotes',
            'source' => 'google_ads',
            'adgroup_id' => '123456789',
            'device' => 'm',
        ]);

        $this->assertSame(
            'https://insuranceforme.online/conventional/?gclid=KEEP_ME&cxtrk=CXTRK_0123456789ABCDEF',
            $redirect
        );
        $this->assertStringNotContainsString('OUTER_GCLID', $redirect);
        $this->assertStringNotContainsString('keyword=', $redirect);
        $this->assertStringNotContainsString('adgroup_id=', $redirect);
    }

    public function test_build_redirect_skips_when_cxtrk_already_present_case_insensitive(): void
    {
        $landing = 'https://example.com/?CXTRK=existing';
        $redirect = GoogleAdsClickRedirect::buildRedirectUrl($landing, [
            'cxtrk' => 'CXTRK_0123456789ABCDEF',
        ]);

        $this->assertSame($landing, $redirect);
    }

    public function test_build_redirect_skips_when_cxtrk_key_is_percent_encoded(): void
    {
        $partial = 'https://example.com/?%63xtrk=existing';
        $this->assertSame($partial, GoogleAdsClickRedirect::buildRedirectUrl($partial, [
            'cxtrk' => 'CXTRK_0123456789ABCDEF',
        ]));

        $full = 'https://example.com/?%63%78%74%72%6b=existing';
        $this->assertSame($full, GoogleAdsClickRedirect::buildRedirectUrl($full, [
            'cxtrk' => 'CXTRK_0123456789ABCDEF',
        ]));
    }

    public function test_parse_click_accepts_redirect_alias_and_cx_registry(): void
    {
        $request = Request::create(
            '/click?redirect=' . urlencode('https://insuranceforme.online/lp')
            . '&cx_campaign=2399&adgroup_id=88&gclid=ABC123',
            'GET'
        );

        $params = GoogleAdsClickRedirect::parseClickRequest($request);

        $this->assertSame('https://insuranceforme.online/lp', $params['final_url']);
        $this->assertSame('ABC123', $params['gclid']);
        $this->assertSame('2399', $params['cx_registry']['cx_campaign']);
        $this->assertSame('88', $params['cx_registry']['cx_adgroup']);
    }

    public function test_parse_click_reads_gclid_from_encoded_redirect_url(): void
    {
        $request = Request::create(
            '/click?redirect=' . urlencode('https://insuranceforme.online/?gclid=inside_final_url') . '&campaign_id=123',
            'GET'
        );

        $params = GoogleAdsClickRedirect::parseClickRequest($request);

        $this->assertSame('https://insuranceforme.online/?gclid=inside_final_url', $params['final_url']);
        $this->assertSame('inside_final_url', $params['gclid']);
        $this->assertArrayNotHasKey('campaign_id', $params);
    }
}
