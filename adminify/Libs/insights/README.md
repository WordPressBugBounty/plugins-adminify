# Pixar Labs Insights

Opt-in weekly usage and feedback for a Pixar Labs plugin, filed on the CRM contact
through `pixarlabs.com/api/plugin/survey` → `jlt-api/v1/survey`. Nothing is sent until
the plugin's own consent says yes.

## Setup in a plugin

1. Copy this folder into the plugin (e.g. `Libs/insights/`).
2. Create one instance, early (on every request: the weekly report runs on cron):

```php
require_once __DIR__ . '/Libs/insights/class-insights.php';

$insights = new PixarLabs_Insights(
	array(
		'slug'            => 'my-plugin',              // installed_product_slug in the CRM
		'version'         => MY_PLUGIN_VERSION,        // plugin_version
		'consent'         => fn( $kind ) => my_plugin_allows( $kind ), // 'usage' | 'feedback'
		'usage'           => fn() => array( 'module_usage' => 'a, b' ), // optional: more contact fields
		'is_pro'          => fn() => my_plugin_is_pro(), // optional: is_premium
		'settings_option' => 'my_plugin_settings',     // optional: re-sync the schedule when saved
		'list_id'         => array( 3 ),               // optional: CRM lists
		'tag_id'          => array( 40 ),              // optional: CRM tags
	)
);
```

3. Stop the schedule on deactivation:

```php
register_deactivation_hook( __FILE__, fn() => wp_clear_scheduled_hook( 'my-plugin_usage_ping' ) );
```

(The hook is `{slug}_usage_ping`, or the `hook` you pass; `$insights->hook()` returns it.)

4. Send feedback, e.g. from a REST route your UI calls:

```php
$insights->feedback( 'Module switched off: x. Reason: y.' ); // false when not allowed
```

Without `settings_option`, call `$insights->sync()` after the plugin saves its consent.

## Notes

- Each custom field you send (`module_usage`, …) must exist in FluentCRM › Custom Fields.
- `pixarlabs_insights_endpoint` filter ( $url, $slug ) points it elsewhere, e.g. a local proxy.
- A REST route that sends feedback must check the user's capability and a nonce.
