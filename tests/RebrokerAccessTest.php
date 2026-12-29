<?php
declare(strict_types=1);

use Rebroker\Admin\RebrokerPage;

final class RebrokerAccessTest extends WP_UnitTestCase
{
    public function test_private_api_requires_editor_access(): void
    {
        $agent = self::factory()->post->create(['post_type' => 'agent', 'post_status' => 'draft']);
        update_post_meta($agent, 'phone', 'sample');
        update_post_meta($agent, '_internal', 'private');

        wp_set_current_user(0);
        foreach (['agents', "agents/$agent", 'offers', 'offers/count'] as $path) {
            $response = rest_do_request(new WP_REST_Request('GET', "/rebroker/v1/$path"));
            $this->assertSame(401, $response->get_status());
        }

        wp_set_current_user(self::factory()->user->create(['role' => 'contributor']));
        $this->assertSame(403, rest_do_request(new WP_REST_Request('GET', '/rebroker/v1/agents'))->get_status());

        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        $response = rest_do_request(new WP_REST_Request('GET', "/rebroker/v1/agents/$agent"));
        $this->assertSame(200, $response->get_status());
        $this->assertArrayHasKey('phone', $response->get_data()['meta']);
        $this->assertArrayNotHasKey('_internal', $response->get_data()['meta']);
        $this->assertSame(403, rest_do_request(new WP_REST_Request('PUT', "/rebroker/v1/offers/$agent"))->get_status());
        $this->assertSame(403, rest_do_request(new WP_REST_Request('DELETE', '/rebroker/v1/delete-all-offers'))->get_status());
    }

    public function test_dashboard_is_only_visible_to_administrators(): void
    {
        $page = new RebrokerPage();
        wp_set_current_user(self::factory()->user->create(['role' => 'editor']));
        $this->assertSame([], $page->addLink([]));
        ob_start();
        $page->render();
        $this->assertSame('', ob_get_clean());

        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        $this->assertStringContainsString('admin.php?page=rebroker', $page->addLink([])[0]);
        ob_start();
        $page->render();
        $html = ob_get_clean();
        foreach (['Rebroker API', 'EstiCRM', 'ASARI', 'IMO',
                  'https://rebroker.pl/kontakt/', 'https://rebroker.pl/cennik/',
                  'id="rb-connection"', 'id="rb-import"',
                  'post-new.php?post_type=agent', 'id="rb-start"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString(esc_attr(rest_url('rebroker/v1/')), $html);
        $this->assertStringNotContainsString('data-clipboard-target', $html);
    }
}
