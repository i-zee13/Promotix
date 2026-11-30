<?php

namespace Tests\Feature;

use Tests\TestCase;

class TransparentClickTrackerHttpTest extends TestCase
{
    public function test_click_redirects_when_only_redirect_param_is_present(): void
    {
        $dest = 'https://example.com/lp?gclid=test&a=1&a=2#top';
        $response = $this->get('/click?redirect='.rawurlencode($dest));

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://example.com/lp?gclid=test&a=1&a=2&cxtrk=CXTRK_', $location);
        $this->assertStringEndsWith('#top', $location);
        $this->assertStringNotContainsString('keyword=', $location);
    }

    public function test_click_rejects_missing_redirect(): void
    {
        $this->get('/click')->assertStatus(400);
    }

    public function test_click_rejects_alias_only_destination(): void
    {
        $this->get('/click?final_url='.rawurlencode('https://example.com/lp'))
            ->assertStatus(400);
    }

    public function test_click_rejects_conflicting_destination_alias(): void
    {
        $this->get(
            '/click?redirect='.rawurlencode('https://clickronix.com/')
            .'&final_url='.rawurlencode('https://example.org/')
        )->assertStatus(400);
    }

    public function test_click_rejects_duplicate_redirect_parameters(): void
    {
        $this->get(
            '/click?redirect='.rawurlencode('https://example.com/a')
            .'&redirect='.rawurlencode('https://example.com/a')
        )->assertStatus(400);
    }

    public function test_click_rejects_http_destination(): void
    {
        $this->get('/click?redirect='.rawurlencode('http://example.com/lp'))
            ->assertStatus(400);
    }

    public function test_click_rejects_javascript_scheme(): void
    {
        $this->get('/click?redirect='.rawurlencode('javascript:alert(1)'))
            ->assertStatus(400);
    }

    public function test_click_rejects_embedded_credentials(): void
    {
        $this->get('/click?redirect='.rawurlencode('https://user:pass@example.com/lp'))
            ->assertStatus(400);
    }

    public function test_click_does_not_inject_outer_campaign_params(): void
    {
        $response = $this->get(
            '/click?redirect='.rawurlencode('https://example.com/lp?utm_source=google')
            .'&keyword=shoes&gclid=OUTER&cx_campaign=99'
        );

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('utm_source=google', $location);
        $this->assertStringContainsString('cxtrk=CXTRK_', $location);
        $this->assertStringNotContainsString('keyword=shoes', $location);
        $this->assertStringNotContainsString('OUTER', $location);
        $this->assertStringNotContainsString('cx_campaign=', $location);
    }

    public function test_public_tracker_docs_are_available(): void
    {
        $this->get('/docs/click-tracker')
            ->assertOk()
            ->assertSee('Transparent Click Tracker', false)
            ->assertSee('CXTRK_', false)
            ->assertSee('cx_account', false)
            ->assertSee('cx_placement', false)
            ->assertSee('support@clickronix.com', false)
            ->assertSee('parallel tracking', false);
    }

    public function test_docs_disclose_complete_registry(): void
    {
        $html = $this->get('/docs/click-tracker')->assertOk()->getContent();

        foreach ([
            'cx_account', 'cx_campaign', 'cx_adgroup', 'cx_creative', 'cx_keyword',
            'cx_device', 'cx_network', 'cx_matchtype', 'cx_placement', 'redirect', 'cxtrk',
        ] as $param) {
            $this->assertStringContainsString($param, $html);
        }
    }
}
