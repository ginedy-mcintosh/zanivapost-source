<?php

declare(strict_types=1);

return [
    'title' => 'Integrations',
    'description' => 'Connect ZanivaPost to your AI apps and automations.',
    'setup' => 'Setup',
    'examples' => 'Try it out',
    'examples_prompts' => 'Copy one of these prompts to get started.',
    'examples_workflows' => 'A few workflows you can build.',
    'setup_guide' => 'Read the setup guide',
    'coming_soon' => 'Coming soon. Want to be notified? Email',
    'manage_keys' => 'Manage keys',
    'key_admin_only' => 'To connect :name, a workspace admin needs to generate this key.',
    'connected' => 'Connected to this workspace.',
    'see_connected' => 'See connected apps',
    'show_config' => 'Show config',
    'package' => 'Package name',
    'ai' => [
        'tagline' => 'Plan and publish posts from :name.',
        'intro' => 'Ask :name to draft, schedule and publish your posts, check what is coming up and see how your channels are doing.',
    ],
    'prompts' => [
        'week' => 'What posts do I have scheduled for this week?',
        'draft' => 'Draft a LinkedIn post about our new feature',
    ],
    'steps' => [
        'listed' => [
            'title' => 'Open ZanivaPost in :name',
            'description' => 'On the ZanivaPost page, click Connect.',
        ],
        'manual_mcp' => [
            'title' => 'Add ZanivaPost to your app',
            'description' => 'Add an MCP server in your app and paste the name and URL, or the config.',
        ],
        'login' => [
            'title' => 'Log in to ZanivaPost',
            'description' => 'Pick the workspace you want to use and click Authorize.',
        ],
        'ask' => [
            'title' => 'Start a chat',
            'description' => 'Ask for what you need in your own words.',
        ],
        'api_key' => [
            'title' => 'Generate an API key',
            'description' => ':name uses it to access this workspace. Each key works with one workspace.',
        ],
        'n8n_node' => [
            'title' => 'Find the ZanivaPost node',
            'description' => 'Search for ZanivaPost in the n8n nodes panel. If you host n8n yourself, install this package in Settings > Community Nodes.',
        ],
        'n8n_credential' => [
            'title' => 'Add your credential',
            'description' => 'Create a ZanivaPost API credential and paste your key.',
        ],
        'n8n_build' => [
            'title' => 'Build your workflow',
            'description' => 'Add the ZanivaPost node, choose Post > Create and pick a channel.',
        ],
        'zapier_open' => [
            'title' => 'Open ZanivaPost on Zapier',
            'description' => 'Accept the invite, then start a new Zap with ZanivaPost.',
        ],
        'zapier_connection' => [
            'title' => 'Connect your account',
            'description' => 'When Zapier asks, paste your key.',
        ],
        'zapier_build' => [
            'title' => 'Build your Zap',
            'description' => 'Pick a ZanivaPost trigger or action.',
        ],
    ],
    'n8n' => [
        'tagline' => 'Automate your posts with n8n.',
        'intro' => 'Create, schedule and publish posts from any n8n workflow with the official ZanivaPost node. The n8n AI Agent can use it as a tool too.',
        'examples' => [
            'sheet' => 'Schedule each row of a Google Sheets content calendar at its date',
            'rss' => 'Add each new article from your blog to a channel\'s queue',
            'notion' => 'Turn each new Notion page into a draft post',
            'agent' => 'Let an AI Agent write posts and save them as drafts for your team to review',
        ],
    ],
    'zapier' => [
        'tagline' => 'Automate your posts with Zapier.',
        'intro' => 'Create posts and ideas from the apps you already use, and start a Zap when a post is published, fails or needs approval.',
        'examples' => [
            'sheet' => 'Schedule each row of a Google Sheets content calendar at its date',
            'wordpress' => 'Add each new WordPress post to a channel\'s queue',
            'slack' => 'Send a Slack message when a post fails to publish',
            'trello' => 'Turn a new Trello card into an idea in ZanivaPost',
        ],
    ],
    'mcp' => [
        'name' => 'Other apps',
        'tagline' => 'Connect any app that supports MCP.',
        'intro' => 'Use ZanivaPost from Cursor, Codex, Grok and any other app that supports MCP.',
    ],

    'media_source_popup' => [
        'title_success' => 'Design received',
        'title_error' => 'Something went wrong',
        'closing' => 'This window will close automatically.',
        'manual_close' => 'You can close this window now.',
        'canva_return' => 'Your design is on its way to ZanivaPost.',
        'title_connected' => 'Connected',
        'google_drive_ready' => 'Google Drive is connected. Pick your file in ZanivaPost.',
        'google_photos_opening' => 'Opening Google Photos…',
    ],
];
