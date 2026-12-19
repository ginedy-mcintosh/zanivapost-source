<?php

declare(strict_types=1);

return [
    'title' => 'Integrazioni',
    'description' => 'Collega ZanivaPost alle tue IA e automazioni.',
    'setup' => 'Configurazione',
    'examples' => 'Provalo',
    'examples_prompts' => 'Copia uno di questi prompt per iniziare.',
    'examples_workflows' => 'Alcuni flussi che puoi creare.',
    'setup_guide' => 'Leggi la guida',
    'coming_soon' => 'Presto disponibile. Vuoi essere avvisato? Scrivi a',
    'manage_keys' => 'Gestisci le chiavi',
    'key_admin_only' => 'Per collegare :name, un admin del workspace deve generare questa chiave.',
    'connected' => 'Collegato a questo workspace.',
    'see_connected' => 'Vedi le app collegate',
    'show_config' => 'Mostra configurazione',
    'package' => 'Nome del pacchetto',
    'ai' => [
        'tagline' => 'Pianifica e pubblica post da :name.',
        'intro' => 'Chiedi a :name di scrivere, programmare e pubblicare i tuoi post, di controllare cosa è in arrivo e come vanno i tuoi canali.',
    ],
    'prompts' => [
        'week' => 'Quali post ho programmato per questa settimana?',
        'draft' => 'Scrivi una bozza di post per LinkedIn sulla nostra nuova funzione',
    ],
    'steps' => [
        'listed' => [
            'title' => 'Apri ZanivaPost in :name',
            'description' => 'Nella pagina di ZanivaPost, fai clic su Connetti.',
        ],
        'manual_mcp' => [
            'title' => 'Aggiungi ZanivaPost alla tua app',
            'description' => 'Aggiungi un server MCP nella tua app e incolla il nome e l\'URL, oppure la configurazione.',
        ],
        'login' => [
            'title' => 'Accedi a ZanivaPost',
            'description' => 'Scegli il workspace che vuoi usare e fai clic su Autorizza.',
        ],
        'ask' => [
            'title' => 'Inizia una chat',
            'description' => 'Chiedi quello che ti serve con parole tue.',
        ],
        'api_key' => [
            'title' => 'Genera una chiave API',
            'description' => ':name la usa per accedere a questo workspace. Ogni chiave funziona con un solo workspace.',
        ],
        'n8n_node' => [
            'title' => 'Trova il nodo ZanivaPost',
            'description' => 'Cerca ZanivaPost nel pannello dei nodi di n8n. Se ospiti n8n in autonomia, installa questo pacchetto in Settings > Community Nodes.',
        ],
        'n8n_credential' => [
            'title' => 'Aggiungi la tua credenziale',
            'description' => 'Crea una credenziale ZanivaPost API e incolla la tua chiave.',
        ],
        'n8n_build' => [
            'title' => 'Crea il tuo flusso',
            'description' => 'Aggiungi il nodo ZanivaPost, scegli Post > Create e seleziona un canale.',
        ],
        'zapier_open' => [
            'title' => 'Apri ZanivaPost su Zapier',
            'description' => 'Accetta l\'invito, poi crea un nuovo Zap con ZanivaPost.',
        ],
        'zapier_connection' => [
            'title' => 'Collega il tuo account',
            'description' => 'Quando Zapier la chiede, incolla la tua chiave.',
        ],
        'zapier_build' => [
            'title' => 'Crea il tuo Zap',
            'description' => 'Scegli un trigger o un\'azione di ZanivaPost.',
        ],
    ],
    'n8n' => [
        'tagline' => 'Automatizza i tuoi post con n8n.',
        'intro' => 'Crea, programma e pubblica post da qualsiasi flusso di n8n con il nodo ufficiale di ZanivaPost. Anche l\'AI Agent di n8n può usarlo come strumento.',
        'examples' => [
            'sheet' => 'Programmare ogni riga di un calendario editoriale di Google Sheets alla sua data',
            'rss' => 'Aggiungere ogni nuovo articolo del tuo blog alla coda di un canale',
            'notion' => 'Trasformare ogni nuova pagina di Notion in una bozza di post',
            'agent' => 'Far scrivere i post a un AI Agent e salvarli come bozze da far rivedere al team',
        ],
    ],
    'zapier' => [
        'tagline' => 'Automatizza i tuoi post con Zapier.',
        'intro' => 'Crea post e idee dalle app che usi già e avvia uno Zap quando un post viene pubblicato, non riesce o richiede approvazione.',
        'examples' => [
            'sheet' => 'Programmare ogni riga di un calendario editoriale di Google Sheets alla sua data',
            'wordpress' => 'Aggiungere ogni nuovo articolo di WordPress alla coda di un canale',
            'slack' => 'Inviare un messaggio su Slack quando un post non viene pubblicato',
            'trello' => 'Trasformare una nuova scheda di Trello in un\'idea su ZanivaPost',
        ],
    ],
    'mcp' => [
        'name' => 'Altre app',
        'tagline' => 'Collega qualsiasi app compatibile con MCP.',
        'intro' => 'Usa ZanivaPost da Cursor, Codex, Grok e qualsiasi altra app compatibile con MCP.',
    ],

    'media_source_popup' => [
        'title_success' => 'Design ricevuto',
        'title_error' => 'Qualcosa è andato storto',
        'closing' => 'Questa finestra si chiuderà automaticamente.',
        'manual_close' => 'Ora puoi chiudere questa finestra.',
        'canva_return' => 'Il tuo design sta arrivando su ZanivaPost.',
        'title_connected' => 'Collegato',
        'google_drive_ready' => 'Google Drive è collegato. Scegli il tuo file in ZanivaPost.',
        'google_photos_opening' => 'Apertura di Google Photos…',
    ],
];
