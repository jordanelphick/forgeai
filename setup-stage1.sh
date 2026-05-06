#!/bin/bash
echo "🚀 Setting up ForgeAI Stage 1 Discovery..."

composer require laravel/ai livewire/livewire

php artisan vendor:publish --provider="Laravel\Ai\AiServiceProvider" --force
php artisan migrate

# Create BriefAgent
cat > app/Agents/BriefAgent.php << 'EOP'
<?php
namespace App\Agents;
use Laravel\Ai\Agent;

class BriefAgent extends Agent
{
    protected string $model = 'claude-3-5-sonnet-20241022'; // or groq/llama-3.3-70b

    public function instructions(): string
    {
        return <<<'PROMPT'
You are ForgeAI's expert Discovery Agent (2026).
Turn client intake data or meeting transcript into structured JSON using this exact schema:

{
  "project_name": "string",
  "business_overview": "string",
  "primary_goals": ["array of strings"],
  "target_audience": "string",
  "key_pages": ["Home", "Services", ...],
  "sitemap_mermaid": "Mermaid.js flowchart code",
  "branding_notes": "string",
  "technical_requirements": ["array"],
  "suggested_package": "Launch | Growth | Scale | Legacy | Custom",
  "timeline_estimate": "10-14 days",
  "ai_features_recommended": ["array"]
}
Be concise and professional.
PROMPT;
    }
}
EOP

# Create Webhook Controller
php artisan make:controller Api/BriefWebhookController --invokable

cat > app/Http/Controllers/Api/BriefWebhookController.php << 'EOP'
<?php
namespace App\Http\Controllers\Api;
use App\Agents\BriefAgent;
use Illuminate\Http\Request;

class BriefWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->all();
        $agent = new BriefAgent();
        $result = $agent->run($data);
        return response()->json($result);
    }
}
EOP

echo "\nRoute::post('/api/brief-webhook', [App\Http\Controllers\Api\BriefWebhookController::class, '__invoke']);" >> routes/api.php

echo "✅ Laravel Stage 1 setup complete!"
