<?php

return [
    /*
     * Milestone 5 (copilot tool-calling loop) is not built yet — blocked on an
     * available ANTHROPIC_API_KEY. This flag exists now so the rest of the stack
     * (docker-compose, .env.example) already has the documented on/off switch in
     * place, defaulting to off, per CLAUDE.md's instruction not to block the
     * transactional milestones on a missing key.
     */
    'enabled' => (bool) env('COPILOT_ENABLED', false),
];
