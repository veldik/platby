<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class McpToken extends Command
{
    protected $signature = 'mcp:token {email : E-mail administrátora} {--revoke : Jen zruší dosavadní MCP tokeny}';

    protected $description = 'Vytvoří nový přístupový token k MCP serveru, nebo zruší dosavadní.';

    public function handle()
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (!$user || !$user->isAdmin()) {
            $this->error('Administrátor s tímto e-mailem neexistuje.');
            return Command::FAILURE;
        }

        if ($this->option('revoke')) {
            $count = $user->tokens()->where('name', 'mcp')->delete();
            $this->info("Zrušené tokeny: $count");
            return Command::SUCCESS;
        }

        $this->line($user->createToken('mcp')->plainTextToken);

        return Command::SUCCESS;
    }
}
